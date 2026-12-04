<?php

namespace App\Support;

use App\Models\Enrollment;
use App\Models\EnrollmentAddress;
use App\Models\EnrollmentMedical;
use App\Models\EnrollmentParent;
use App\Models\EnrollmentSpecialNeed;

/**
 * The choices offered on the enrollment edit form.
 *
 * Values are stored exactly as the old app stored them, so existing records
 * still match. That includes the old spelling "TUBERCOLOSIS": the stored value
 * is kept and only the label shown to people is corrected.
 *
 * A record may already hold a value that is not in these lists (old data was
 * never checked). Such a value is offered as an extra choice for that record,
 * so editing it neither rejects the save nor silently drops the value.
 */
final class EnrollmentOptions
{
    /** @var array<string, string> */
    private const LEARNING_CLASSIFICATIONS = [
        'GRADED' => 'Graded',
        'NON-GRADED' => 'Non-graded',
    ];

    /** @var array<string, string> */
    private const LEARNING_MODALITIES = [
        'BLENDED (COMBINATION)' => 'Blended (combination)',
        'HOMESCHOOLING' => 'Homeschooling',
        'MODULAR (PRINT)' => 'Modular (print)',
        'RADIO-BASED TELEVISION' => 'Radio-based television',
        'EDUCATIONAL TELEVISION' => 'Educational television',
        'MODULAR (DIGITAL)' => 'Modular (digital)',
        'ONLINE' => 'Online',
    ];

    /** @var array<string, string> */
    private const ADDRESS_STATUSES = [
        'Rental' => 'Rental',
        'Owned' => 'Owned',
        'Living With Relatives' => 'Living with relatives',
        'Inherited' => 'Inherited',
    ];

    /** @var array<string, string> */
    private const EMERGENCY_CONTACTS = [
        'FATHER' => 'Father',
        'MOTHER' => 'Mother',
        'GUARDIAN' => 'Guardian',
    ];

    /** @var array<string, string> */
    private const MEDICAL_CONDITIONS = [
        'ERROR OF REFRACTION' => 'Error of refraction',
        'SEIZURE' => 'Seizure',
        'ANEMIA' => 'Anemia',
        'FRACTURE/DISLOCATION' => 'Fracture/dislocation',
        'ASTHMA' => 'Asthma',
        'HEART ILLNESS' => 'Heart illness',
        'BLEEDING DISORDER' => 'Bleeding disorder',
    ];

    /** @var array<string, string> */
    private const CHRONIC_CONDITIONS = [
        'TUBERCOLOSIS' => 'Tuberculosis',
        'DIABETES MELLITUS' => 'Diabetes mellitus',
        'HYPERTENSION' => 'Hypertension',
        'STROKE/ HEART ATTACK' => 'Stroke/heart attack',
        'DEPRESSION' => 'Depression',
        'KIDNEY PROBLEMS' => 'Kidney problems',
    ];

    /** @var array<string, string> */
    private const DIAGNOSES = [
        'ADHD' => 'ADHD: Attention Deficit Hyperactivity Disorder',
        'ASD' => 'ASD: Autism Spectrum Disorder',
        'CP' => 'CP: Cerebral Palsy',
        'E-B D' => 'E-B D: Emotional-Behavioral Disorder',
        'HI' => 'HI: Hearing Impairment',
        'ID' => 'ID: Intellectual Disability',
        'LD' => 'LD: Learning Disability',
        'MD' => 'MD: Multiple Disabilities',
        'O/P H' => 'O/P H: Orthopedic/Physical Handicap',
        'S/L D' => 'S/L D: Speech/Language Disorder',
        'SHP/CD' => 'SHP/CD: Special Health Problem/Chronic Disease',
        'VI' => 'VI: Visual Impairment',
        'NONE' => 'None',
    ];

    /** @var array<string, string> */
    private const SHPCD_SUBTYPES = [
        'NONE' => 'None',
        'CANCER' => 'Cancer',
        'NON-CANCER' => 'Non-cancer',
    ];

    /** @var array<string, string> */
    private const VI_SUBTYPES = [
        'NONE' => 'None',
        'BLIND' => 'Blind',
        'LOW-VISION' => 'Low vision',
    ];

    /** @var array<string, string> */
    private const MANIFESTATIONS = [
        'DiAK' => 'Difficulty in applying knowledge',
        'DiC' => 'Difficulty in communicating',
        'DiDIB' => 'Difficulty in displaying interpersonal behavior',
        'DiH' => 'Difficulty in hearing',
        'DiM' => 'Difficulty in mobility',
        'DiPAS' => 'Difficulty in performing adaptive skills',
        'DiRCPAaU' => 'Difficulty in remembering, concentrating, paying attention and understanding',
        'DiS' => 'Difficulty in seeing',
        'NONE' => 'None',
    ];

    /**
     * Every choice list for one enrollment, including any value that record
     * already holds.
     *
     * @return array<string, list<array{value: string, label: string}>>
     */
    public static function choices(Enrollment $enrollment): array
    {
        // These rows may not exist yet. The relation properties are typed as
        // always present, so read them as what they really are: a row or nothing.
        $enrollment->loadMissing(['address', 'parents', 'medical', 'specialNeeds']);

        $address = $enrollment->getRelation('address');
        $address = $address instanceof EnrollmentAddress ? $address : null;
        $parents = $enrollment->getRelation('parents');
        $parents = $parents instanceof EnrollmentParent ? $parents : null;
        $medical = $enrollment->getRelation('medical');
        $medical = $medical instanceof EnrollmentMedical ? $medical : null;
        $specialNeeds = $enrollment->getRelation('specialNeeds');
        $specialNeeds = $specialNeeds instanceof EnrollmentSpecialNeed ? $specialNeeds : null;

        return [
            'learning_classification' => self::merge(self::LEARNING_CLASSIFICATIONS, [$enrollment->learning_classification]),
            'learning_modality' => self::merge(self::LEARNING_MODALITIES, $enrollment->learning_modality ?? []),
            'address_status' => self::merge(self::ADDRESS_STATUSES, [
                $address?->current_address_status,
                $address?->permanent_address_status,
            ]),
            'emergency_contact' => self::merge(self::EMERGENCY_CONTACTS, [$parents?->emergency_contact]),
            'medical_conditions' => self::merge(self::MEDICAL_CONDITIONS, $medical->medical_conditions ?? []),
            'chronic_conditions' => self::merge(self::CHRONIC_CONDITIONS, $medical->chronic_conditions ?? []),
            'diagnosis' => self::merge(self::DIAGNOSES, $specialNeeds->diagnosis ?? []),
            'shpcd_subtype' => self::merge(self::SHPCD_SUBTYPES, [$specialNeeds?->shpcd_subtype]),
            'vi_subtype' => self::merge(self::VI_SUBTYPES, [$specialNeeds?->vi_subtype]),
            'manifestations' => self::merge(self::MANIFESTATIONS, $specialNeeds->manifestations ?? []),
        ];
    }

    /**
     * The same choice lists for an enrollment that does not exist yet, so the
     * public enrollment form offers exactly what the edit form does.
     *
     * @return array<string, list<array{value: string, label: string}>>
     */
    public static function defaults(): array
    {
        return [
            'learning_classification' => self::merge(self::LEARNING_CLASSIFICATIONS, []),
            'learning_modality' => self::merge(self::LEARNING_MODALITIES, []),
            'address_status' => self::merge(self::ADDRESS_STATUSES, []),
            'emergency_contact' => self::merge(self::EMERGENCY_CONTACTS, []),
            'medical_conditions' => self::merge(self::MEDICAL_CONDITIONS, []),
            'chronic_conditions' => self::merge(self::CHRONIC_CONDITIONS, []),
            'diagnosis' => self::merge(self::DIAGNOSES, []),
            'shpcd_subtype' => self::merge(self::SHPCD_SUBTYPES, []),
            'vi_subtype' => self::merge(self::VI_SUBTYPES, []),
            'manifestations' => self::merge(self::MANIFESTATIONS, []),
        ];
    }

    /**
     * Just the accepted values for a new enrollment, for validation.
     *
     * @return array<string, list<string>>
     */
    public static function allowedForNew(): array
    {
        return array_map(
            fn (array $choices): array => array_column($choices, 'value'),
            self::defaults(),
        );
    }

    /**
     * Just the accepted values, for validation.
     *
     * @return array<string, list<string>>
     */
    public static function allowed(Enrollment $enrollment): array
    {
        return array_map(
            fn (array $choices): array => array_column($choices, 'value'),
            self::choices($enrollment),
        );
    }

    /**
     * @param  array<string, string>  $canonical
     * @param  array<int, mixed>  $stored
     * @return list<array{value: string, label: string}>
     */
    private static function merge(array $canonical, array $stored): array
    {
        $choices = [];

        foreach ($canonical as $value => $label) {
            $choices[] = ['value' => (string) $value, 'label' => $label];
        }

        foreach ($stored as $value) {
            if (is_string($value) && $value !== '' && ! array_key_exists($value, $canonical)) {
                $canonical[$value] = $value;
                $choices[] = ['value' => $value, 'label' => $value];
            }
        }

        return $choices;
    }
}
