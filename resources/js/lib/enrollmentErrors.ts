/**
 * Pure helpers for the enrollment wizard's validation-error display.
 */

/**
 * Maps a validation error key to the wizard step that owns the field.
 * Array errors arrive as e.g. `diagnosis.3`, so match on the base key.
 */
export const fieldSteps: Record<string, number> = {
    // 1. Enrollment details
    grade_level: 1,
    lrn: 1,
    last_grade_level_completed: 1,
    last_school_year_completed: 1,
    last_school_attended: 1,
    last_school_id: 1,
    attended_early_learning_program_name: 1,
    four_ps_household_number: 1,
    learning_classification: 1,
    learning_modality: 1,

    // 2. Personal information
    first_name: 2,
    middle_name: 2,
    last_name: 2,
    extension: 2,
    birth_date: 2,
    sex: 2,
    place_of_birth: 2,
    psa_bcn: 2,
    mother_tongue_id: 2,
    religion_id: 2,
    indigenous_group_id: 2,

    // 3. Address
    current_house_number: 3,
    current_street_name: 3,
    current_barangay: 3,
    current_municipality: 3,
    current_province: 3,
    current_country: 3,
    current_zip_code: 3,
    current_address_status: 3,
    permanent_house_number: 3,
    permanent_street_name: 3,
    permanent_barangay: 3,
    permanent_municipality: 3,
    permanent_province: 3,
    permanent_country: 3,
    permanent_zip_code: 3,
    permanent_address_status: 3,

    // 4. Parents and guardian
    father_first_name: 4,
    father_middle_name: 4,
    father_last_name: 4,
    father_contact_number: 4,
    father_occupation: 4,
    father_relationship_status: 4,
    father_communication: 4,
    mother_first_name: 4,
    mother_middle_name: 4,
    mother_last_name: 4,
    mother_contact_number: 4,
    mother_occupation: 4,
    mother_relationship_status: 4,
    mother_communication: 4,
    guardian_first_name: 4,
    guardian_middle_name: 4,
    guardian_last_name: 4,
    guardian_contact_number: 4,
    guardian_occupation: 4,
    guardian_relationship_status: 4,
    guardian_communication: 4,
    emergency_contact: 4,

    // 5. Medical information
    allergy_medicine: 5,
    allergy_pollen: 5,
    allergy_food: 5,
    allergy_others: 5,
    medical_conditions: 5,
    medical_conditions_others: 5,
    surgery_date: 5,
    surgery_hospital: 5,
    surgery_body_part: 5,
    medication_type: 5,
    medication_dosage_schedule: 5,
    chronic_conditions: 5,
    cancer_type: 5,
    chronic_conditions_others: 5,
    exposed_to_covid: 5,
    pertinent_information: 5,

    // 6. Special needs
    diagnosis: 6,
    diagnosis_others: 6,
    shpcd_subtype: 6,
    vi_subtype: 6,
    manifestations: 6,
    manifestations_others: 6,
    pwd_id_number: 6,
    website: 6,
};

/** The wizard step that owns `field`; unknown fields fall back to step 1. */
export function stepForField(field: string): number {
    return fieldSteps[field.split('.')[0]] ?? 1;
}

/**
 * Returns the error for a field, including the first array-item error.
 * Laravel reports checkbox-list failures as `diagnosis.0`, `diagnosis.1`, etc.
 */
export function fieldError(
    errors: Record<string, string>,
    field: string,
): string | undefined {
    if (errors[field]) {
        return errors[field];
    }

    const arrayKey = Object.keys(errors).find((key) =>
        key.startsWith(`${field}.`),
    );

    return arrayKey ? errors[arrayKey] : undefined;
}

/**
 * Laravel reports array validation errors with a numeric index, e.g.
 * "The selected diagnosis.0 is invalid." Strip the index so the summary
 * reads like a normal sentence.
 */
export function humanizeError(message: string): string {
    return message.replace(/\.\d+/g, '');
}

/**
 * The step to open after a failed submit: the earliest step containing an
 * error, or `null` when there are no errors.
 */
export function firstErrorStep(errors: Record<string, string>): number | null {
    const keys = Object.keys(errors);

    if (keys.length === 0) {
        return null;
    }

    return keys.reduce((earliest, key) => {
        const step = stepForField(key);

        return step < earliest ? step : earliest;
    }, totalSteps);
}

/** Total number of wizard steps. */
export const totalSteps = 6;
