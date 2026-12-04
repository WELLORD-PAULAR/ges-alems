<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Sex;
use App\Models\Enrollment;
use App\Models\Section;
use App\Models\User;
use App\Services\EnrollmentMedicalDataAudit;
use App\Support\SchoolYear;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MasterlistController
{
    /**
     * Fixed export-column whitelist.
     *
     * Request values are only used as keys into this definition.
     * They are never used as raw SQL column names.
     *
     * @return array<string, array{label: string, group: string, value: \Closure}>
     */
    private function columns(): array
    {
        return [
            // Personal information
            'student.first_name' => [
                'label' => 'First Name',
                'group' => 'personal',
                'value' => fn (Enrollment $e) => $e->student?->first_name,
            ],
            'student.middle_name' => [
                'label' => 'Middle Name',
                'group' => 'personal',
                'value' => fn (Enrollment $e) => $e->student?->middle_name,
            ],
            'student.last_name' => [
                'label' => 'Last Name',
                'group' => 'personal',
                'value' => fn (Enrollment $e) => $e->student?->last_name,
            ],
            'student.extension' => [
                'label' => 'Name Extension',
                'group' => 'personal',
                'value' => fn (Enrollment $e) => $e->student?->extension,
            ],
            'student.birth_date' => [
                'label' => 'Birth Date',
                'group' => 'personal',
                'value' => fn (Enrollment $e) => $e->student?->birth_date?->format('Y-m-d'),
            ],
            'student.sex' => [
                'label' => 'Sex',
                'group' => 'personal',
                'value' => fn (Enrollment $e) => $e->student?->sex instanceof Sex
                    ? $e->student->sex->label()
                    : $e->student?->sex,
            ],
            'student.place_of_birth' => [
                'label' => 'Place of Birth',
                'group' => 'personal',
                'value' => fn (Enrollment $e) => $e->student?->place_of_birth,
            ],
            'student.psa_bcn' => [
                'label' => 'PSA Birth Certificate Number',
                'group' => 'personal',
                'value' => fn (Enrollment $e) => $e->student?->psa_bcn,
            ],
            'student.mother_tongue' => [
                'label' => 'Mother Tongue',
                'group' => 'personal',
                'value' => fn (Enrollment $e) => $e->student?->motherTongue?->name,
            ],
            'student.religion' => [
                'label' => 'Religion',
                'group' => 'personal',
                'value' => fn (Enrollment $e) => $e->student?->religion?->name,
            ],
            'student.indigenous_group' => [
                'label' => 'Indigenous Group',
                'group' => 'personal',
                'value' => fn (Enrollment $e) => $e->student?->indigenousGroup?->name,
            ],

            // Learning information
            'enrollment.school_year' => [
                'label' => 'School Year',
                'group' => 'learning',
                'value' => fn (Enrollment $e) => $e->school_year,
            ],
            'enrollment.grade_level' => [
                'label' => 'Grade Level',
                'group' => 'learning',
                'value' => fn (Enrollment $e) => $e->grade_level->label(),
            ],
            'enrollment.section' => [
                'label' => 'Section',
                'group' => 'learning',
                'value' => fn (Enrollment $e) => $e->section?->name,
            ],
            'enrollment.lrn' => [
                'label' => 'LRN',
                'group' => 'learning',
                'value' => fn (Enrollment $e) => $e->lrn,
            ],
            'enrollment.learning_classification' => [
                'label' => 'Learning Classification',
                'group' => 'learning',
                'value' => fn (Enrollment $e) => $e->learning_classification,
            ],
            'enrollment.last_grade_level_completed' => [
                'label' => 'Last Grade Level Completed',
                'group' => 'learning',
                'value' => fn (Enrollment $e) => $e->last_grade_level_completed,
            ],
            'enrollment.last_school_year_completed' => [
                'label' => 'Last School Year Completed',
                'group' => 'learning',
                'value' => fn (Enrollment $e) => $e->last_school_year_completed,
            ],
            'enrollment.last_school_attended' => [
                'label' => 'Last School Attended',
                'group' => 'learning',
                'value' => fn (Enrollment $e) => $e->last_school_attended,
            ],
            'enrollment.last_school_id' => [
                'label' => 'Last School ID',
                'group' => 'learning',
                'value' => fn (Enrollment $e) => $e->last_school_id,
            ],
            'enrollment.attended_early_learning_program_name' => [
                'label' => 'Early Learning Program',
                'group' => 'learning',
                'value' => fn (Enrollment $e) => $e->attended_early_learning_program_name,
            ],
            'enrollment.four_ps_household_number' => [
                'label' => '4Ps Household Number',
                'group' => 'learning',
                'value' => fn (Enrollment $e) => $e->four_ps_household_number,
            ],
            'enrollment.learning_modality' => [
                'label' => 'Learning Modality',
                'group' => 'learning',
                'value' => fn (Enrollment $e) => $e->learning_modality,
            ],

            // Enrollment status
            'enrollment.verification' => [
                'label' => 'Verification Status',
                'group' => 'status',
                'value' => fn (Enrollment $e) => $e->verification->label(),
            ],
            'enrollment.created_at' => [
                'label' => 'Enrollment Date',
                'group' => 'status',
                'value' => fn (Enrollment $e) => $e->created_at?->format('Y-m-d H:i:s'),
            ],

            // Address
            'address.current_house_number' => [
                'label' => 'Current House Number',
                'group' => 'address',
                'value' => fn (Enrollment $e) => $e->address?->current_house_number,
            ],
            'address.current_street_name' => [
                'label' => 'Current Street',
                'group' => 'address',
                'value' => fn (Enrollment $e) => $e->address?->current_street_name,
            ],
            'address.current_barangay' => [
                'label' => 'Current Barangay',
                'group' => 'address',
                'value' => fn (Enrollment $e) => $e->address?->current_barangay,
            ],
            'address.current_municipality' => [
                'label' => 'Current Municipality',
                'group' => 'address',
                'value' => fn (Enrollment $e) => $e->address?->current_municipality,
            ],
            'address.current_province' => [
                'label' => 'Current Province',
                'group' => 'address',
                'value' => fn (Enrollment $e) => $e->address?->current_province,
            ],
            'address.current_country' => [
                'label' => 'Current Country',
                'group' => 'address',
                'value' => fn (Enrollment $e) => $e->address?->current_country,
            ],
            'address.current_zip_code' => [
                'label' => 'Current ZIP Code',
                'group' => 'address',
                'value' => fn (Enrollment $e) => $e->address?->current_zip_code,
            ],
            'address.current_address_status' => [
                'label' => 'Current Address Status',
                'group' => 'address',
                'value' => fn (Enrollment $e) => $e->address?->current_address_status,
            ],
            'address.permanent_house_number' => [
                'label' => 'Permanent House Number',
                'group' => 'address',
                'value' => fn (Enrollment $e) => $e->address?->permanent_house_number,
            ],
            'address.permanent_street_name' => [
                'label' => 'Permanent Street',
                'group' => 'address',
                'value' => fn (Enrollment $e) => $e->address?->permanent_street_name,
            ],
            'address.permanent_barangay' => [
                'label' => 'Permanent Barangay',
                'group' => 'address',
                'value' => fn (Enrollment $e) => $e->address?->permanent_barangay,
            ],
            'address.permanent_municipality' => [
                'label' => 'Permanent Municipality',
                'group' => 'address',
                'value' => fn (Enrollment $e) => $e->address?->permanent_municipality,
            ],
            'address.permanent_province' => [
                'label' => 'Permanent Province',
                'group' => 'address',
                'value' => fn (Enrollment $e) => $e->address?->permanent_province,
            ],
            'address.permanent_country' => [
                'label' => 'Permanent Country',
                'group' => 'address',
                'value' => fn (Enrollment $e) => $e->address?->permanent_country,
            ],
            'address.permanent_zip_code' => [
                'label' => 'Permanent ZIP Code',
                'group' => 'address',
                'value' => fn (Enrollment $e) => $e->address?->permanent_zip_code,
            ],
            'address.permanent_address_status' => [
                'label' => 'Permanent Address Status',
                'group' => 'address',
                'value' => fn (Enrollment $e) => $e->address?->permanent_address_status,
            ],

            // Parents and guardian
            'parents.father_last_name' => [
                'label' => 'Father Last Name',
                'group' => 'parents',
                'value' => fn (Enrollment $e) => $e->parents?->father_last_name,
            ],
            'parents.father_first_name' => [
                'label' => 'Father First Name',
                'group' => 'parents',
                'value' => fn (Enrollment $e) => $e->parents?->father_first_name,
            ],
            'parents.father_middle_name' => [
                'label' => 'Father Middle Name',
                'group' => 'parents',
                'value' => fn (Enrollment $e) => $e->parents?->father_middle_name,
            ],
            'parents.father_contact_number' => [
                'label' => 'Father Contact Number',
                'group' => 'parents',
                'value' => fn (Enrollment $e) => $e->parents?->father_contact_number,
            ],
            'parents.father_occupation' => [
                'label' => 'Father Occupation',
                'group' => 'parents',
                'value' => fn (Enrollment $e) => $e->parents?->father_occupation,
            ],
            'parents.father_relationship_status' => [
                'label' => 'Father Relationship Status',
                'group' => 'parents',
                'value' => fn (Enrollment $e) => $e->parents?->father_relationship_status,
            ],
            'parents.father_communication' => [
                'label' => 'Father Communication',
                'group' => 'parents',
                'value' => fn (Enrollment $e) => $e->parents?->father_communication,
            ],
            'parents.mother_last_name' => [
                'label' => 'Mother Last Name',
                'group' => 'parents',
                'value' => fn (Enrollment $e) => $e->parents?->mother_last_name,
            ],
            'parents.mother_first_name' => [
                'label' => 'Mother First Name',
                'group' => 'parents',
                'value' => fn (Enrollment $e) => $e->parents?->mother_first_name,
            ],
            'parents.mother_middle_name' => [
                'label' => 'Mother Middle Name',
                'group' => 'parents',
                'value' => fn (Enrollment $e) => $e->parents?->mother_middle_name,
            ],
            'parents.mother_contact_number' => [
                'label' => 'Mother Contact Number',
                'group' => 'parents',
                'value' => fn (Enrollment $e) => $e->parents?->mother_contact_number,
            ],
            'parents.mother_occupation' => [
                'label' => 'Mother Occupation',
                'group' => 'parents',
                'value' => fn (Enrollment $e) => $e->parents?->mother_occupation,
            ],
            'parents.mother_relationship_status' => [
                'label' => 'Mother Relationship Status',
                'group' => 'parents',
                'value' => fn (Enrollment $e) => $e->parents?->mother_relationship_status,
            ],
            'parents.mother_communication' => [
                'label' => 'Mother Communication',
                'group' => 'parents',
                'value' => fn (Enrollment $e) => $e->parents?->mother_communication,
            ],
            'parents.guardian_last_name' => [
                'label' => 'Guardian Last Name',
                'group' => 'parents',
                'value' => fn (Enrollment $e) => $e->parents?->guardian_last_name,
            ],
            'parents.guardian_first_name' => [
                'label' => 'Guardian First Name',
                'group' => 'parents',
                'value' => fn (Enrollment $e) => $e->parents?->guardian_first_name,
            ],
            'parents.guardian_middle_name' => [
                'label' => 'Guardian Middle Name',
                'group' => 'parents',
                'value' => fn (Enrollment $e) => $e->parents?->guardian_middle_name,
            ],
            'parents.guardian_contact_number' => [
                'label' => 'Guardian Contact Number',
                'group' => 'parents',
                'value' => fn (Enrollment $e) => $e->parents?->guardian_contact_number,
            ],
            'parents.guardian_occupation' => [
                'label' => 'Guardian Occupation',
                'group' => 'parents',
                'value' => fn (Enrollment $e) => $e->parents?->guardian_occupation,
            ],
            'parents.guardian_relationship_status' => [
                'label' => 'Guardian Relationship Status',
                'group' => 'parents',
                'value' => fn (Enrollment $e) => $e->parents?->guardian_relationship_status,
            ],
            'parents.guardian_communication' => [
                'label' => 'Guardian Communication',
                'group' => 'parents',
                'value' => fn (Enrollment $e) => $e->parents?->guardian_communication,
            ],
            'parents.emergency_contact' => [
                'label' => 'Emergency Contact',
                'group' => 'parents',
                'value' => fn (Enrollment $e) => $e->parents?->emergency_contact,
            ],

            // Optional medical information
            'medical.allergy_medicine' => [
                'label' => 'Medicine Allergies',
                'group' => 'medical',
                'value' => fn (Enrollment $e) => $e->medical?->allergy_medicine,
            ],
            'medical.allergy_pollen' => [
                'label' => 'Pollen Allergies',
                'group' => 'medical',
                'value' => fn (Enrollment $e) => $e->medical?->allergy_pollen,
            ],
            'medical.allergy_food' => [
                'label' => 'Food Allergies',
                'group' => 'medical',
                'value' => fn (Enrollment $e) => $e->medical?->allergy_food,
            ],
            'medical.allergy_others' => [
                'label' => 'Other Allergies',
                'group' => 'medical',
                'value' => fn (Enrollment $e) => $e->medical?->allergy_others,
            ],
            'medical.medical_conditions' => [
                'label' => 'Medical Conditions',
                'group' => 'medical',
                'value' => fn (Enrollment $e) => $e->medical?->medical_conditions,
            ],
            'medical.medical_conditions_others' => [
                'label' => 'Other Medical Conditions',
                'group' => 'medical',
                'value' => fn (Enrollment $e) => $e->medical?->medical_conditions_others,
            ],
            'medical.surgery_date' => [
                'label' => 'Surgery Date',
                'group' => 'medical',
                'value' => fn (Enrollment $e) => $e->medical?->surgery_date?->format('Y-m-d'),
            ],
            'medical.surgery_hospital' => [
                'label' => 'Surgery Hospital',
                'group' => 'medical',
                'value' => fn (Enrollment $e) => $e->medical?->surgery_hospital,
            ],
            'medical.surgery_body_part' => [
                'label' => 'Surgery Body Part',
                'group' => 'medical',
                'value' => fn (Enrollment $e) => $e->medical?->surgery_body_part,
            ],
            'medical.medication_type' => [
                'label' => 'Medication Type',
                'group' => 'medical',
                'value' => fn (Enrollment $e) => $e->medical?->medication_type,
            ],
            'medical.medication_dosage_schedule' => [
                'label' => 'Medication Dosage and Schedule',
                'group' => 'medical',
                'value' => fn (Enrollment $e) => $e->medical?->medication_dosage_schedule,
            ],
            'medical.chronic_conditions' => [
                'label' => 'Chronic Conditions',
                'group' => 'medical',
                'value' => fn (Enrollment $e) => $e->medical?->chronic_conditions,
            ],
            'medical.cancer_type' => [
                'label' => 'Cancer Type',
                'group' => 'medical',
                'value' => fn (Enrollment $e) => $e->medical?->cancer_type,
            ],
            'medical.chronic_conditions_others' => [
                'label' => 'Other Chronic Conditions',
                'group' => 'medical',
                'value' => fn (Enrollment $e) => $e->medical?->chronic_conditions_others,
            ],
            'medical.exposed_to_covid' => [
                'label' => 'Exposed to COVID',
                'group' => 'medical',
                'value' => fn (Enrollment $e) => $e->medical?->exposed_to_covid,
            ],
            'medical.pertinent_information' => [
                'label' => 'Pertinent Medical Information',
                'group' => 'medical',
                'value' => fn (Enrollment $e) => $e->medical?->pertinent_information,
            ],

            // Optional special-needs information
            'special_needs.diagnosis' => [
                'label' => 'Diagnosis',
                'group' => 'special_needs',
                'value' => fn (Enrollment $e) => $e->specialNeeds?->diagnosis,
            ],
            'special_needs.diagnosis_others' => [
                'label' => 'Diagnosis: others',
                'group' => 'special_needs',
                'value' => fn (Enrollment $e) => $e->specialNeeds?->diagnosis_others,
            ],
            'special_needs.shpcd_subtype' => [
                'label' => 'SHPCD Subtype',
                'group' => 'special_needs',
                'value' => fn (Enrollment $e) => $e->specialNeeds?->shpcd_subtype,
            ],
            'special_needs.vi_subtype' => [
                'label' => 'Visual Impairment Subtype',
                'group' => 'special_needs',
                'value' => fn (Enrollment $e) => $e->specialNeeds?->vi_subtype,
            ],
            'special_needs.manifestations' => [
                'label' => 'Manifestations',
                'group' => 'special_needs',
                'value' => fn (Enrollment $e) => $e->specialNeeds?->manifestations,
            ],
            'special_needs.manifestations_others' => [
                'label' => 'Manifestations: others',
                'group' => 'special_needs',
                'value' => fn (Enrollment $e) => $e->specialNeeds?->manifestations_others,
            ],
            'special_needs.has_pwd_id' => [
                'label' => 'Has PWD ID',
                'group' => 'special_needs',
                'value' => fn (Enrollment $e) => $e->specialNeeds?->has_pwd_id,
            ],
            'special_needs.pwd_id_number' => [
                'label' => 'PWD ID number',
                'group' => 'special_needs',
                'value' => fn (Enrollment $e) => $e->specialNeeds?->pwd_id_number,
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function groupLabels(): array
    {
        return [
            'personal' => 'Personal Information',
            'learning' => 'Learning Information',
            'status' => 'Enrollment Status',
            'address' => 'Address',
            'parents' => 'Parents and Guardian',
            'medical' => 'Medical Information',
            'special_needs' => 'Special Needs',
        ];
    }

    /**
     * @return list<string>
     */
    private function defaultColumns(): array
    {
        return array_keys(array_filter(
            $this->columns(),
            fn (array $definition) => ! in_array($definition['group'], ['medical', 'special_needs'], true),
        ));
    }

    public function index(Request $request): Response
    {
        $schoolYears = $this->availableSchoolYears();

        $validated = $request->validate([
            'school_year' => ['nullable', 'string', Rule::in($schoolYears)],
            'section_id' => ['nullable', 'integer'],
        ]);

        $schoolYear = $validated['school_year'] ?? SchoolYear::current();
        $sectionId = isset($validated['section_id'])
            ? (int) $validated['section_id']
            : null;

        $sections = Section::query()
            ->where('school_year', $schoolYear)
            ->orderBy('name')
            ->get()
            ->map(fn (Section $section) => [
                'id' => $section->id,
                'name' => $section->name,
                'grade_level' => $section->grade_level->label(),
            ]);

        if ($sectionId !== null && ! $sections->contains('id', (int) $sectionId)) {
            $sectionId = null;
        }

        $definitions = $this->columns();
        $groups = [];

        foreach ($this->groupLabels() as $groupKey => $groupLabel) {
            $groupColumns = [];

            foreach ($definitions as $key => $definition) {
                if ($definition['group'] === $groupKey) {
                    $groupColumns[] = [
                        'key' => $key,
                        'label' => $definition['label'],
                    ];
                }
            }

            $groups[] = [
                'key' => $groupKey,
                'label' => $groupLabel,
                'columns' => $groupColumns,
            ];
        }

        return Inertia::render('admin/masterlist/Index', [
            'schoolYear' => $schoolYear,
            'schoolYears' => $schoolYears,
            'sectionId' => $sectionId,
            'sections' => $sections,
            'columnGroups' => $groups,
            'defaultColumns' => $this->defaultColumns(),
            'summary' => $this->summary($schoolYear, $sectionId),
        ]);
    }

    public function download(Request $request, EnrollmentMedicalDataAudit $medicalDataAudit): StreamedResponse
    {
        $definitions = $this->columns();
        $allowedColumns = array_keys($definitions);
        $schoolYears = $this->availableSchoolYears();

        $validated = $request->validate([
            'school_year' => ['required', 'string', Rule::in($schoolYears)],
            'section_id' => ['nullable', 'integer'],
            'columns' => ['required', 'array', 'min:1'],
            'columns.*' => ['required', 'string', 'distinct', Rule::in($allowedColumns)],
        ]);

        $schoolYear = $validated['school_year'];
        $sectionId = isset($validated['section_id'])
            ? (int) $validated['section_id']
            : null;

        if ($sectionId !== null) {
            $sectionExists = Section::query()
                ->whereKey($sectionId)
                ->where('school_year', $schoolYear)
                ->exists();

            if (! $sectionExists) {
                abort(422, 'The selected section does not belong to the selected school year.');
            }
        }

        $selectedColumns = $validated['columns'];
        $sensitiveColumns = array_values(array_filter(
            $selectedColumns,
            fn (string $column): bool => in_array(
                $definitions[$column]['group'],
                ['medical', 'special_needs'],
                true,
            ),
        ));

        if ($sensitiveColumns !== []) {
            $user = $request->user();
            abort_unless($user instanceof User, 403);

            $medicalDataAudit->recordView(
                $user,
                null,
                'admin.masterlist.download',
                [
                    'school_year' => $schoolYear,
                    'section_id' => $sectionId,
                    'columns' => $sensitiveColumns,
                ],
            );
        }

        $query = $this->filteredQuery($schoolYear, $sectionId)
            ->with([
                'student.motherTongue',
                'student.religion',
                'student.indigenousGroup',
                'section',
                'address',
                'parents',
                'medical',
                'specialNeeds',
            ]);

        $filename = 'masterlist_'.$schoolYear.'_'.now()->format('Ymd_His').'.csv';

        return response()->streamDownload(function () use ($query, $selectedColumns, $definitions) {
            $output = fopen('php://output', 'w');

            if ($output === false) {
                return;
            }

            // UTF-8 BOM helps spreadsheet applications display names correctly.
            fwrite($output, "\xEF\xBB\xBF");

            $headers = array_map(
                fn (string $key) => $definitions[$key]['label'],
                $selectedColumns,
            );

            fputcsv($output, $headers, ',', '"', '\\');

            foreach ($query->lazyById(250, 'id') as $enrollment) {
                $row = [];

                foreach ($selectedColumns as $key) {
                    $value = $definitions[$key]['value']($enrollment);
                    $row[] = $this->safeCsvValue($value);
                }

                fputcsv($output, $row, ',', '"', '\\');
            }

            fclose($output);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    /**
     * @return Builder<Enrollment>
     */
    private function filteredQuery(string $schoolYear, ?int $sectionId): Builder
    {
        return Enrollment::query()
            ->where('school_year', $schoolYear)
            ->when(
                $sectionId !== null,
                fn (Builder $query) => $query->where('section_id', $sectionId),
            );
    }

    /**
     * @return array{
     *     total: int,
     *     fourPsBeneficiaries: int,
     *     indigenousGroups: list<array{name: string, male: int, female: int, total: int}>,
     *     motherTongues: list<array{name: string, male: int, female: int, total: int}>,
     *     religions: list<array{name: string, male: int, female: int, total: int}>
     * }
     */
    private function summary(string $schoolYear, ?int $sectionId): array
    {
        $query = $this->filteredQuery($schoolYear, $sectionId);

        $fourPsCount = (clone $query)
            ->whereNotNull('four_ps_household_number')
            ->whereRaw("TRIM(four_ps_household_number) <> ''")
            ->count();

        return [
            'total' => (clone $query)->count(),
            'fourPsBeneficiaries' => $fourPsCount,
            'indigenousGroups' => $this->genderBreakdown(
                $schoolYear,
                $sectionId,
                'indigenous_groups',
                'indigenous_group_id',
            ),
            'motherTongues' => $this->genderBreakdown(
                $schoolYear,
                $sectionId,
                'mother_tongues',
                'mother_tongue_id',
            ),
            'religions' => $this->genderBreakdown(
                $schoolYear,
                $sectionId,
                'religions',
                'religion_id',
            ),
        ];
    }

    /**
     * Lookup table and foreign-key names are fixed by the controller.
     *
     * @param  'indigenous_groups'|'mother_tongues'|'religions'  $lookupTable
     * @param  'indigenous_group_id'|'mother_tongue_id'|'religion_id'  $foreignKey
     * @return list<array{name: string, male: int, female: int, total: int}>
     */
    private function genderBreakdown(
        string $schoolYear,
        ?int $sectionId,
        string $lookupTable,
        string $foreignKey,
    ): array {
        $rows = DB::table('enrollments')
            ->join('students', 'students.id', '=', 'enrollments.student_id')
            ->leftJoin($lookupTable, "{$lookupTable}.id", '=', "students.{$foreignKey}")
            ->where('enrollments.school_year', $schoolYear)
            ->when(
                $sectionId !== null,
                fn ($query) => $query->where('enrollments.section_id', $sectionId),
            )
            ->selectRaw(match ($lookupTable) {
                'indigenous_groups' => "COALESCE(indigenous_groups.name, 'Not specified') as name",
                'mother_tongues' => "COALESCE(mother_tongues.name, 'Not specified') as name",
                'religions' => "COALESCE(religions.name, 'Not specified') as name",
            })
            ->selectRaw(
                'SUM(CASE WHEN students.sex = ? THEN 1 ELSE 0 END) as male_count',
                [Sex::Male->value],
            )
            ->selectRaw(
                'SUM(CASE WHEN students.sex = ? THEN 1 ELSE 0 END) as female_count',
                [Sex::Female->value],
            )
            ->selectRaw('COUNT(*) as total_count')
            ->groupBy("{$lookupTable}.name")
            ->orderBy("{$lookupTable}.name")
            ->get();

        return array_values($rows->map(function ($row): array {
            $male = (int) $row->male_count;
            $female = (int) $row->female_count;

            return [
                'name' => (string) $row->name,
                'male' => $male,
                'female' => $female,
                'total' => (int) $row->total_count,
            ];
        })->all());
    }

    /**
     * @return list<string>
     */
    private function availableSchoolYears(): array
    {
        $configuredYears = SchoolYear::options();

        $databaseYears = DB::table('enrollments')
            ->whereNotNull('school_year')
            ->distinct()
            ->pluck('school_year')
            ->filter(fn ($year) => SchoolYear::isValid((string) $year))
            ->map(fn ($year) => (string) $year)
            ->all();

        $years = array_unique([
            SchoolYear::current(),
            ...$configuredYears,
            ...$databaseYears,
        ]);

        $years = array_values(array_filter(
            $years,
            fn ($year) => SchoolYear::isValid($year),
        ));

        rsort($years);

        return $years;
    }

    private function safeCsvValue(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        if ($value instanceof \DateTimeInterface) {
            $value = $value->format('Y-m-d H:i:s');
        } elseif (is_bool($value)) {
            $value = $value ? 'Yes' : 'No';
        } elseif (is_array($value)) {
            $value = implode(', ', array_map(
                fn ($item) => is_scalar($item) || $item === null
                    ? (string) $item
                    : json_encode($item, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                $value,
            ));
        } elseif (! is_scalar($value)) {
            $value = (string) $value;
        }

        $value = (string) $value;

        // Prevent spreadsheet formula injection from imported or user-entered data.
        if (preg_match('/^\s*[=+\-@]/u', $value) === 1) {
            return "'".$value;
        }

        return $value;
    }
}
