<?php

namespace App\Http\Requests\Verification;

use App\Enums\GradeLevel;
use App\Enums\Sex;
use App\Enums\VerificationStatus;
use App\Models\Enrollment;
use App\Rules\PwdIdNumber;
use App\Rules\SchoolYear;
use App\Services\EnrollmentUpdater;
use App\Support\EnrollmentOptions;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use LogicException;

/**
 * Saves every group of one enrollment at once: the student, the enrollment, and
 * the address, parents, medical and special-needs records.
 *
 * Teachers and admins may edit the details. Only an admin may change the
 * verification status, and only along the paths the team agreed (see
 * {@see VerificationStatus::allowedTransitions()}).
 */
class UpdateEnrollmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && ($user->isAdmin() || $user->isTeacher());
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $enrollment = $this->enrollment();
        $allowed = EnrollmentOptions::allowed($enrollment);

        return array_merge(
            // Blank means "leave the status alone".
            ['verification' => ['nullable', Rule::enum(VerificationStatus::class)]],
            $this->studentRules(),
            $this->enrollmentRules($enrollment, $allowed),
            $this->addressRules($allowed),
            $this->parentsRules($allowed),
            $this->medicalRules($allowed),
            $this->specialNeedsRules($allowed),
        );
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'enrollment.school_year.unique' => 'This student already has an enrollment for that school year.',
            'enrollment.lrn.regex' => 'The LRN must be digits only, up to 12 of them.',
            'enrollment.last_school_id.regex' => 'The school ID must be digits only, up to 10 of them.',
            'student.birth_date.before_or_equal' => 'The birth date cannot be in the future.',
        ];
    }

    /**
     * The status rules, checked once the fields themselves are valid.
     *
     * @return array<int, Closure(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $enrollment = $this->enrollment();
            $requested = VerificationStatus::tryFrom((string) $this->input('verification'));

            // Blank, or invalid (which the field rule reports).
            if ($requested === null) {
                return;
            }

            // The same rules, and the same messages, as changeStatus().
            $problem = EnrollmentUpdater::statusChangeProblem($enrollment->verification, $requested, $this->user());

            if ($problem !== null) {
                $validator->errors()->add('verification', $problem);
            }
        }];
    }

    private function enrollment(): Enrollment
    {
        $enrollment = $this->route('enrollment');

        if (! $enrollment instanceof Enrollment) {
            throw new LogicException('The enrollment route parameter is missing.');
        }

        return $enrollment;
    }

    /**
     * @return list<string>
     */
    private function text(int $max): array
    {
        return ['nullable', 'string', 'max:'.$max];
    }

    /**
     * @return array<string, array<mixed>>
     */
    private function studentRules(): array
    {
        return [
            'student' => ['required', 'array'],
            'student.last_name' => ['required', 'string', 'max:50'],
            'student.first_name' => ['required', 'string', 'max:50'],
            'student.middle_name' => $this->text(50),
            'student.extension' => $this->text(10),
            'student.birth_date' => ['nullable', 'date', 'before_or_equal:today'],
            'student.sex' => ['nullable', Rule::enum(Sex::class)],
            'student.place_of_birth' => $this->text(100),
            'student.psa_bcn' => $this->text(20),
            'student.mother_tongue_id' => ['nullable', 'integer', Rule::exists('mother_tongues', 'id')],
            'student.religion_id' => ['nullable', 'integer', Rule::exists('religions', 'id')],
            'student.indigenous_group_id' => ['nullable', 'integer', Rule::exists('indigenous_groups', 'id')],
        ];
    }

    /**
     * @param  array<string, list<string>>  $allowed
     * @return array<string, array<mixed>>
     */
    private function enrollmentRules(Enrollment $enrollment, array $allowed): array
    {
        return [
            'enrollment' => ['required', 'array'],
            'enrollment.grade_level' => ['required', Rule::enum(GradeLevel::class)],
            'enrollment.school_year' => [
                'required',
                'string',
                new SchoolYear,
                // A student has one enrollment per school year.
                Rule::unique('enrollments', 'school_year')
                    ->where('student_id', $enrollment->student_id)
                    ->ignore($enrollment->id),
            ],
            'enrollment.lrn' => ['nullable', 'regex:/^\d{1,12}$/'],
            'enrollment.learning_classification' => ['nullable', Rule::in($allowed['learning_classification'])],
            'enrollment.last_grade_level_completed' => $this->text(10),
            'enrollment.last_school_year_completed' => $this->text(20),
            'enrollment.last_school_attended' => $this->text(100),
            'enrollment.last_school_id' => ['nullable', 'regex:/^\d{1,10}$/'],
            'enrollment.attended_early_learning_program_name' => $this->text(100),
            'enrollment.four_ps_household_number' => $this->text(30),
            'enrollment.learning_modality' => ['nullable', 'array'],
            'enrollment.learning_modality.*' => ['string', Rule::in($allowed['learning_modality'])],
        ];
    }

    /**
     * @param  array<string, list<string>>  $allowed
     * @return array<string, array<mixed>>
     */
    private function addressRules(array $allowed): array
    {
        $rules = ['address' => ['sometimes', 'array']];

        foreach (['current', 'permanent'] as $kind) {
            $rules["address.{$kind}_house_number"] = $this->text(20);
            $rules["address.{$kind}_street_name"] = $this->text(100);
            $rules["address.{$kind}_barangay"] = $this->text(100);
            $rules["address.{$kind}_municipality"] = $this->text(100);
            $rules["address.{$kind}_province"] = $this->text(100);
            $rules["address.{$kind}_country"] = $this->text(100);
            $rules["address.{$kind}_zip_code"] = $this->text(10);
            $rules["address.{$kind}_address_status"] = ['nullable', Rule::in($allowed['address_status'])];
        }

        return $rules;
    }

    /**
     * @param  array<string, list<string>>  $allowed
     * @return array<string, array<mixed>>
     */
    private function parentsRules(array $allowed): array
    {
        $rules = ['parents' => ['sometimes', 'array']];

        foreach (['father', 'mother', 'guardian'] as $who) {
            $rules["parents.{$who}_last_name"] = $this->text(50);
            $rules["parents.{$who}_first_name"] = $this->text(50);
            $rules["parents.{$who}_middle_name"] = $this->text(50);
            $rules["parents.{$who}_contact_number"] = $this->text(20);
            $rules["parents.{$who}_occupation"] = $this->text(100);
            $rules["parents.{$who}_relationship_status"] = $this->text(50);
            $rules["parents.{$who}_communication"] = $this->text(50);
        }

        $rules['parents.emergency_contact'] = ['nullable', Rule::in($allowed['emergency_contact'])];

        return $rules;
    }

    /**
     * @param  array<string, list<string>>  $allowed
     * @return array<string, array<mixed>>
     */
    private function medicalRules(array $allowed): array
    {
        return [
            'medical' => ['sometimes', 'array'],
            'medical.allergy_medicine' => $this->text(100),
            'medical.allergy_pollen' => $this->text(100),
            'medical.allergy_food' => $this->text(100),
            'medical.allergy_others' => $this->text(100),
            'medical.medical_conditions' => ['nullable', 'array'],
            'medical.medical_conditions.*' => ['string', Rule::in($allowed['medical_conditions'])],
            'medical.medical_conditions_others' => $this->text(100),
            'medical.surgery_date' => ['nullable', 'date'],
            'medical.surgery_hospital' => $this->text(100),
            'medical.surgery_body_part' => $this->text(100),
            'medical.medication_type' => $this->text(100),
            'medical.medication_dosage_schedule' => $this->text(100),
            'medical.chronic_conditions' => ['nullable', 'array'],
            'medical.chronic_conditions.*' => ['string', Rule::in($allowed['chronic_conditions'])],
            'medical.cancer_type' => $this->text(100),
            'medical.chronic_conditions_others' => $this->text(100),
            'medical.exposed_to_covid' => ['nullable', 'boolean'],
            'medical.pertinent_information' => $this->text(255),
        ];
    }

    /**
     * @param  array<string, list<string>>  $allowed
     * @return array<string, array<mixed>>
     */
    private function specialNeedsRules(array $allowed): array
    {
        return [
            'special_needs' => ['sometimes', 'array'],
            'special_needs.diagnosis' => ['nullable', 'array'],
            'special_needs.diagnosis.*' => ['string', Rule::in($allowed['diagnosis'])],
            'special_needs.diagnosis_others' => $this->text(100),
            'special_needs.shpcd_subtype' => ['nullable', Rule::in($allowed['shpcd_subtype'])],
            'special_needs.vi_subtype' => ['nullable', Rule::in($allowed['vi_subtype'])],
            'special_needs.manifestations' => ['nullable', 'array'],
            'special_needs.manifestations.*' => ['string', Rule::in($allowed['manifestations'])],
            'special_needs.manifestations_others' => $this->text(100),
            'special_needs.pwd_id_number' => ['nullable', 'string', new PwdIdNumber],
        ];
    }
}
