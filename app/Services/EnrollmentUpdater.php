<?php

namespace App\Services;

use App\Enums\VerificationStatus;
use App\Exceptions\StatusChangeNotAllowed;
use App\Models\AuditLog;
use App\Models\Enrollment;
use App\Models\Section;
use App\Models\User;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Saves a whole enrollment in one transaction: the student, the enrollment,
 * and the address, parents, medical and special-needs records. Either every
 * group is saved or none is.
 *
 * Each group that is sent replaces that group: a blank value clears the field.
 * (The old app skipped blank values, so a field could never be emptied.) A
 * group that is not sent is left alone.
 *
 * It also enforces what a change means for the rest of the record:
 * - A student who becomes Withdrawn, Dropped or Transferred Out loses their
 *   section.
 * - A student whose grade level or school year changes loses a section that no
 *   longer fits.
 * Both are written to the audit log, together with who made the change.
 *
 * This is also the one place that changes a verification status. The edit form
 * goes through update(), and anything that only needs to change the status
 * (a one-click Verify or Reject button) goes through changeStatus(). Both use
 * the same rules and write the same audit entry, so a status can never change
 * without a record of who changed it.
 */
final class EnrollmentUpdater
{
    public const STUDENT_FIELDS = [
        'last_name', 'first_name', 'middle_name', 'extension', 'birth_date', 'sex',
        'place_of_birth', 'psa_bcn', 'mother_tongue_id', 'religion_id', 'indigenous_group_id',
    ];

    public const ENROLLMENT_FIELDS = [
        'grade_level', 'school_year', 'lrn', 'learning_classification',
        'last_grade_level_completed', 'last_school_year_completed', 'last_school_attended',
        'last_school_id', 'attended_early_learning_program_name', 'four_ps_household_number',
        'learning_modality',
    ];

    public const ADDRESS_FIELDS = [
        'current_house_number', 'current_street_name', 'current_barangay', 'current_municipality',
        'current_province', 'current_country', 'current_zip_code', 'current_address_status',
        'permanent_house_number', 'permanent_street_name', 'permanent_barangay', 'permanent_municipality',
        'permanent_province', 'permanent_country', 'permanent_zip_code', 'permanent_address_status',
    ];

    public const PARENTS_FIELDS = [
        'father_last_name', 'father_first_name', 'father_middle_name', 'father_contact_number',
        'father_occupation', 'father_relationship_status', 'father_communication',
        'mother_last_name', 'mother_first_name', 'mother_middle_name', 'mother_contact_number',
        'mother_occupation', 'mother_relationship_status', 'mother_communication',
        'guardian_last_name', 'guardian_first_name', 'guardian_middle_name', 'guardian_contact_number',
        'guardian_occupation', 'guardian_relationship_status', 'guardian_communication',
        'emergency_contact',
    ];

    public const MEDICAL_FIELDS = [
        'allergy_medicine', 'allergy_pollen', 'allergy_food', 'allergy_others',
        'medical_conditions', 'medical_conditions_others',
        'surgery_date', 'surgery_hospital', 'surgery_body_part',
        'medication_type', 'medication_dosage_schedule',
        'chronic_conditions', 'cancer_type', 'chronic_conditions_others',
        'exposed_to_covid', 'pertinent_information',
    ];

    public const SPECIAL_NEEDS_FIELDS = [
        'diagnosis', 'diagnosis_others', 'shpcd_subtype', 'vi_subtype',
        'manifestations', 'manifestations_others', 'pwd_id_number',
    ];

    /** Stored as JSON lists. */
    public const ARRAY_FIELDS = [
        'learning_modality', 'medical_conditions', 'chronic_conditions', 'diagnosis', 'manifestations',
    ];

    public const BOOLEAN_FIELDS = ['exposed_to_covid'];

    /**
     * @param  array<string, mixed>  $data  The validated request data.
     * @return array{status_changed: bool, section_cleared: bool}
     */
    public function update(Enrollment $enrollment, array $data, User $actor): array
    {
        return DB::transaction(function () use ($enrollment, $data, $actor): array {
            $enrollment->loadMissing(['student', 'section']);

            $student = $enrollment->student;
            $previousStatus = $enrollment->verification;
            // A student with no section has no section row to read.
            $previousSection = $enrollment->section_id === null ? null : $enrollment->section;

            /** @var array<string, mixed> $studentData */
            $studentData = $data['student'];
            /** @var array<string, mixed> $enrollmentData */
            $enrollmentData = $data['enrollment'];

            $student->update($this->pick($studentData, self::STUDENT_FIELDS));
            $enrollment->fill($this->pick($enrollmentData, self::ENROLLMENT_FIELDS));

            $requested = isset($data['verification'])
                ? VerificationStatus::tryFrom((string) $data['verification'])
                : null;
            $newStatus = $requested ?? $previousStatus;
            $statusChanged = $newStatus !== $previousStatus;
            $enrollment->verification = $newStatus;

            $clearedBecause = null;

            if ($enrollment->section_id !== null) {
                if ($statusChanged && $newStatus->releasesSection()) {
                    $clearedBecause = 'status';
                } elseif ($previousSection !== null && ! $previousSection->accepts($enrollment)) {
                    $clearedBecause = 'placement';
                }

                if ($clearedBecause !== null) {
                    $enrollment->section_id = null;
                }
            }

            $enrollment->save();

            $this->saveChild(
                $enrollment->address,
                $data['address'] ?? null,
                self::ADDRESS_FIELDS,
                fn (array $values): Model => $enrollment->address()->create($values),
            );
            $this->saveChild(
                $enrollment->parents,
                $data['parents'] ?? null,
                self::PARENTS_FIELDS,
                fn (array $values): Model => $enrollment->parents()->create($values),
            );
            $this->saveChild(
                $enrollment->medical,
                $data['medical'] ?? null,
                self::MEDICAL_FIELDS,
                fn (array $values): Model => $enrollment->medical()->create($values),
            );
            $this->saveChild(
                $enrollment->specialNeeds,
                $data['special_needs'] ?? null,
                self::SPECIAL_NEEDS_FIELDS,
                fn (array $values): Model => $enrollment->specialNeeds()->create($values),
            );

            if ($statusChanged) {
                $this->logStatusChange(
                    $enrollment,
                    $previousStatus,
                    $newStatus,
                    $actor,
                    $clearedBecause === 'status' ? $previousSection : null,
                );
            }

            if ($clearedBecause === 'placement') {
                AuditLog::create([
                    'user_id' => $actor->id,
                    'enrollment_id' => $enrollment->id,
                    'event' => AuditLog::EVENT_SECTION_CLEARED,
                    'old_value' => $previousSection->name,
                    'new_value' => null,
                    'meta' => $this->auditMeta($enrollment, $actor) + [
                        'reason' => 'grade level or school year changed',
                        'section_id' => $previousSection->id,
                    ],
                ]);
            }

            return [
                'status_changed' => $statusChanged,
                'section_cleared' => $clearedBecause !== null,
            ];
        });
    }

    /**
     * Change only the status of an enrollment, under the same rules and with
     * the same audit entry as the edit form. Use this for quick actions such as
     * a Verify or Reject button.
     *
     * A student who becomes Withdrawn, Dropped or Transferred Out loses their
     * section. Asking for the status the student already has does nothing.
     *
     * @return array{status_changed: bool, section_cleared: bool}
     *
     * @throws StatusChangeNotAllowed when the actor may not make this change
     */
    public function changeStatus(Enrollment $enrollment, VerificationStatus $to, User $actor): array
    {
        $problem = self::statusChangeProblem($enrollment->verification, $to, $actor);

        if ($problem !== null) {
            throw new StatusChangeNotAllowed($problem);
        }

        return DB::transaction(function () use ($enrollment, $to, $actor): array {
            $enrollment->loadMissing(['student', 'section']);

            $from = $enrollment->verification;

            if ($to === $from) {
                return ['status_changed' => false, 'section_cleared' => false];
            }

            // A student with no section has no section row to read.
            $previousSection = $enrollment->section_id === null ? null : $enrollment->section;
            $clearsSection = $previousSection !== null && $to->releasesSection();

            $enrollment->verification = $to;

            if ($clearsSection) {
                $enrollment->section_id = null;
            }

            $enrollment->save();

            $this->logStatusChange($enrollment, $from, $to, $actor, $clearsSection ? $previousSection : null);

            return ['status_changed' => true, 'section_cleared' => $clearsSection];
        });
    }

    /**
     * Why this person may not make this status change, or null when they may.
     * Staying on the same status is never a problem.
     *
     * The edit form and changeStatus() both ask this, so the rules and the
     * messages are written once.
     */
    public static function statusChangeProblem(VerificationStatus $from, VerificationStatus $to, ?User $actor): ?string
    {
        if ($to === $from) {
            return null;
        }

        if ($actor === null || ! $actor->isAdmin()) {
            return 'Only an admin can change a student\'s status.';
        }

        if ($from->canTransitionTo($to)) {
            return null;
        }

        return sprintf(
            'A student who is %s cannot be changed to %s. Allowed next statuses: %s.',
            $from->label(),
            $to->label(),
            implode(', ', array_map(
                fn (VerificationStatus $status): string => $status->label(),
                $from->allowedTransitions(),
            )),
        );
    }

    private function logStatusChange(Enrollment $enrollment, VerificationStatus $from, VerificationStatus $to, User $actor, ?Section $clearedSection): void
    {
        AuditLog::create([
            'user_id' => $actor->id,
            'enrollment_id' => $enrollment->id,
            'event' => AuditLog::EVENT_STATUS_CHANGED,
            'old_value' => $from->value,
            'new_value' => $to->value,
            'meta' => $this->auditMeta($enrollment, $actor) + [
                'section_cleared' => $clearedSection === null
                    ? null
                    : ['id' => $clearedSection->id, 'name' => $clearedSection->name],
            ],
        ]);
    }

    /**
     * Who and what a log entry is about, kept in the entry so it still reads
     * correctly after the account or the enrollment has been deleted.
     *
     * @return array{name: string, actor: array{name: string, email: string}}
     */
    private function auditMeta(Enrollment $enrollment, User $actor): array
    {
        return [
            'name' => $enrollment->student->fullName(),
            'actor' => ['name' => $actor->name, 'email' => $actor->email],
        ];
    }

    /**
     * Update the record if there is one. Create it only when the group has
     * something in it, so saving an empty form never adds an empty row.
     *
     * @param  list<string>  $fields
     * @param  Closure(array<string, mixed>): Model  $create
     */
    private function saveChild(?Model $existing, mixed $group, array $fields, Closure $create): void
    {
        if (! is_array($group)) {
            return;
        }

        /** @var array<string, mixed> $group */
        $values = $this->pick($group, $fields);

        if ($existing !== null) {
            $existing->update($values);

            return;
        }

        if (! $this->isBlank($values)) {
            $create($values);
        }
    }

    /**
     * Only the known fields, in a stored shape: blank text becomes null, lists
     * become clean string lists, and yes/no values become booleans.
     *
     * @param  array<string, mixed>  $source
     * @param  list<string>  $fields
     * @return array<string, mixed>
     */
    private function pick(array $source, array $fields): array
    {
        $values = [];

        foreach ($fields as $field) {
            $value = $source[$field] ?? null;

            if (in_array($field, self::ARRAY_FIELDS, true)) {
                $values[$field] = is_array($value)
                    ? array_values(array_filter($value, fn (mixed $item): bool => is_string($item) && $item !== ''))
                    : [];
            } elseif (in_array($field, self::BOOLEAN_FIELDS, true)) {
                $values[$field] = filter_var($value, FILTER_VALIDATE_BOOLEAN);
            } else {
                $values[$field] = $value === '' ? null : $value;
            }
        }

        return $values;
    }

    /**
     * @param  array<string, mixed>  $values
     */
    private function isBlank(array $values): bool
    {
        foreach ($values as $value) {
            if ($value !== null && $value !== '' && $value !== [] && $value !== false) {
                return false;
            }
        }

        return true;
    }
}
