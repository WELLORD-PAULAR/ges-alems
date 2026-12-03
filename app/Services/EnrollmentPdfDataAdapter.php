<?php

namespace App\Services;

use App\Models\Enrollment;

class EnrollmentPdfDataAdapter
{
    /**
     * @return array<string, mixed>
     */
    public function adapt(Enrollment $enrollment): array
    {
        $enrollment->loadMissing([
            'student.motherTongue',
            'student.religion',
            'student.indigenousGroup',
            'address',
            'parents',
            'medical',
            'specialNeeds',
        ]);

        $student = $enrollment->student;
        $address = $enrollment->address;
        $parents = $enrollment->parents;
        $medical = $enrollment->medical;
        $specialNeeds = $enrollment->specialNeeds;

        $birthDate = $student->birth_date?->format('Y-m-d');

        return [
            'ed_school_year' => $enrollment->school_year,
            'ed_lrn' => $enrollment->lrn,
            'ed_grade_level' => $enrollment->grade_level->value,
            'pi_learning_classification' => $enrollment->learning_classification ?? 'GRADED',
            'pi__attended_early_learning_program_name' => $enrollment->attended_early_learning_program_name,
            'pi_psa_bcn' => $student->psa_bcn,
            'pi_birth_date' => $birthDate,
            'pi_last_name' => $student->last_name,
            'pi_first_name' => $student->first_name,
            'pi_middle_name' => $student->middle_name,
            'pi_extension' => $student->extension,
            'pi_sex' => $student->sex?->value,
            'pi_place_of_birth' => $student->place_of_birth,
            'mother_tongue_name' => $student->motherTongue?->name,
            'religion_name' => $student->religion?->name,
            'indigenous_group_name' => $student->indigenousGroup?->name,
            'ac_4ps_household_number' => $enrollment->four_ps_household_number,

            'ca_house_number' => $address?->current_house_number,
            'ca_street_name' => $address?->current_street_name,
            'ca_barangay' => $address?->current_barangay,
            'ca_municipality' => $address?->current_municipality,
            'ca_provice' => $address?->current_province,
            'ca_country' => $address?->current_country ?: 'Philippines',
            'ca_zipcode' => $address?->current_zip_code,
            'pa_house_number' => $address?->permanent_house_number,
            'pa_street_name' => $address?->permanent_street_name,
            'pa_barangay' => $address?->permanent_barangay,
            'pa_municipality' => $address?->permanent_municipality,
            'pa_province' => $address?->permanent_province,
            'pa_country' => $address?->permanent_country ?: 'Philippines',
            'pa_zip_code' => $address?->permanent_zip_code,

            'fi_last_name' => $parents?->father_last_name,
            'fi_first_name' => $parents?->father_first_name,
            'fi_middle_name' => $parents?->father_middle_name,
            'fi_contact_number' => $parents?->father_contact_number,
            'mi_last_name' => $parents?->mother_last_name,
            'mi_first_name' => $parents?->mother_first_name,
            'mi_middle_name' => $parents?->mother_middle_name,
            'mi_contact_number' => $parents?->mother_contact_number,
            'gi_last_name' => $parents?->guardian_last_name,
            'gi_first_name' => $parents?->guardian_first_name,
            'gi_middle_name' => $parents?->guardian_middle_name,
            'gi_contact_number' => $parents?->guardian_contact_number,

            'snep_a1_diagnosis' => $this->listString($specialNeeds?->diagnosis),
            'snep_a1_sub_shpcd' => $specialNeeds?->shpcd_subtype,
            'snep_a1_sub_vi' => $specialNeeds?->vi_subtype,
            'snep_a2_manifestations' => $this->listString($specialNeeds?->manifestations),
            'snep_pwd_id' => $specialNeeds?->has_pwd_id ? 1 : 0,

            'rl_last_grade_level_completed' => $enrollment->last_grade_level_completed,
            'rl_last_school_year_completed' => $enrollment->last_school_year_completed,
            'rl_school_attended' => $enrollment->last_school_attended,
            'rl_school_id' => $enrollment->last_school_id,
            'li_learning_modality' => $this->listString($enrollment->learning_modality),

            'mf_a_medicine' => $medical?->allergy_medicine,
            'mf_a_pollen' => $medical?->allergy_pollen,
            'mf_a_food' => $medical?->allergy_food,
            'mf_a_others' => $medical?->allergy_others,
            'mf_o_medical_conditions' => $this->listString($medical?->medical_conditions),
            'mf_o_others' => $medical?->medical_conditions_others,
            'mf_sh_surgery_date' => $medical?->surgery_date?->format('Y-m-d'),
            'mf_sh_hospital_name' => $medical?->surgery_hospital,
            'mf_sh_bodypart_affected' => $medical?->surgery_body_part,
            'mf_tm_type' => $medical?->medication_type,
            'mf_tm_dosage_schedule' => $medical?->medication_dosage_schedule,
            'mf_mc_conditions' => $this->listString($medical?->chronic_conditions),
            'mf_mc_cancer_type' => $medical?->cancer_type,
            'mf_mc_others' => $medical?->chronic_conditions_others,
            'mf_exposure_c_v' => $medical?->exposed_to_covid ? 1 : 0,
            'mf_o_pertinent_information' => $medical?->pertinent_information,
        ];
    }

    /**
     * @param  list<string>|null  $values
     */
    private function listString(?array $values): string
    {
        return $values === null ? '' : implode(', ', $values);
    }
}
