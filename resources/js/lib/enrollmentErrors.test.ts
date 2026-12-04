import { describe, expect, it } from 'vitest';
import {
    fieldError,
    firstErrorStep,
    humanizeError,
    stepForField,
    totalSteps,
} from './enrollmentErrors';

describe('stepForField', () => {
    it('maps each field to its wizard step', () => {
        expect(stepForField('grade_level')).toBe(1);
        expect(stepForField('first_name')).toBe(2);
        expect(stepForField('current_barangay')).toBe(3);
        expect(stepForField('father_first_name')).toBe(4);
        expect(stepForField('surgery_date')).toBe(5);
        expect(stepForField('diagnosis')).toBe(6);
    });

    it('maps array errors to the base field step', () => {
        expect(stepForField('diagnosis.0')).toBe(6);
        expect(stepForField('diagnosis.12')).toBe(6);
        expect(stepForField('medical_conditions.3')).toBe(5);
    });

    it('falls back to step 1 for unknown fields', () => {
        expect(stepForField('unknown_field')).toBe(1);
        expect(stepForField('')).toBe(1);
    });
});

describe('firstErrorStep', () => {
    it('returns null when there are no errors', () => {
        expect(firstErrorStep({})).toBeNull();
    });

    it('returns the earliest step containing an error', () => {
        expect(
            firstErrorStep({
                surgery_date: 'The surgery date must be before today.',
                grade_level: 'The grade level field is required.',
            }),
        ).toBe(1);

        expect(
            firstErrorStep({
                'diagnosis.0': 'The selected diagnosis.0 is invalid.',
                surgery_date: 'The surgery date must be before today.',
            }),
        ).toBe(5);
    });

    it('accounts for array errors when picking the earliest step', () => {
        expect(
            firstErrorStep({
                'manifestations.1': 'The selected manifestations.1 is invalid.',
                current_zip_code: 'Required.',
            }),
        ).toBe(3);
    });

    it('returns a valid step within the wizard range', () => {
        const step = firstErrorStep({ 'diagnosis.99': 'Invalid.' });

        expect(step).toBe(6);
        expect(totalSteps).toBe(6);
    });
});

describe('fieldError', () => {
    it('returns the direct field error', () => {
        expect(fieldError({ diagnosis: 'Pick one.' }, 'diagnosis')).toBe(
            'Pick one.',
        );
    });

    it('returns the first array-item error', () => {
        expect(
            fieldError(
                { 'diagnosis.0': 'Invalid.', 'diagnosis.1': 'Also invalid.' },
                'diagnosis',
            ),
        ).toBe('Invalid.');
    });

    it('returns undefined when the field has no error', () => {
        expect(fieldError({ first_name: 'Required.' }, 'diagnosis')).toBe(
            undefined,
        );
    });
});

describe('humanizeError', () => {
    it('strips numeric array indexes', () => {
        expect(humanizeError('The selected diagnosis.0 is invalid.')).toBe(
            'The selected diagnosis is invalid.',
        );
        expect(
            humanizeError('The selected manifestations.12 is invalid.'),
        ).toBe('The selected manifestations is invalid.');
    });

    it('leaves plain messages unchanged', () => {
        expect(humanizeError('The grade level field is required.')).toBe(
            'The grade level field is required.',
        );
    });
});
