<?php

use App\Enums\VerificationStatus;
use App\Models\Enrollment;
use App\Models\EnrollmentMedical;
use App\Models\EnrollmentSpecialNeed;
use App\Models\Student;
use App\Support\EnrollmentOptions;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function enrollmentPayload(array $overrides = []): array
{
    return array_merge([
        'grade_level' => '3',
        'lrn' => '123456789012',

        'first_name' => 'Juan',
        'middle_name' => 'Dela Cruz',
        'last_name' => 'Santos',
        'birth_date' => '2010-05-15',
        'sex' => 'MALE',
        'place_of_birth' => 'Baguio City',

        'current_house_number' => '12',
        'current_street_name' => 'Sample Street',
        'current_barangay' => 'Gibraltar',
        'current_municipality' => 'Baguio City',
        'current_province' => 'Benguet',
        'current_country' => 'Philippines',

        'father_first_name' => 'Pedro',
        'father_last_name' => 'Santos',
    ], $overrides);
}

/*
|--------------------------------------------------------------------------
| Public access
|--------------------------------------------------------------------------
*/

test('guests can view the enrollment form', function () {
    $this->get(route('enrollment.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('enrollment/Create')
            ->has('gradeLevels')
            ->has('sexOptions'));
});

test('guests can view the enrollment success page', function () {
    $this->get(route('enrollment.success'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('enrollment/Success')
            ->where('submission', null));
});

test('right after submitting, the success page shows the reference once', function () {
    $this->followingRedirects()
        ->post(route('enrollment.store'), enrollmentPayload(['psa_bcn' => '2018 4140436']))
        ->assertOk()
        ->assertInertia(function (Assert $page) {
            $enrollment = Enrollment::query()->with('student')->firstOrFail();

            $page->component('enrollment/Success')
                ->where('submission.reference', sprintf('ENR-%06d', $enrollment->id))
                ->where('submission.name', $enrollment->student->fullName())
                ->where('submission.lrn', '123456789012')
                ->has('submission.school_year')
                ->has('submission.submitted_on');
        });

    // Flashed once: opening the page again shows no summary.
    $this->get(route('enrollment.success'))
        ->assertInertia(fn (Assert $page) => $page->where('submission', null));
});

test('the birth certificate number is optional and saved when given', function () {
    $this->post(route('enrollment.store'), enrollmentPayload(['psa_bcn' => '2018-4140 436']))
        ->assertRedirect(route('enrollment.success'));

    expect(Student::query()->firstOrFail()->psa_bcn)->toBe('2018-4140 436');
});

test('the birth certificate number accepts only digits, spaces and hyphens, up to 20 characters', function (string $value) {
    $this->post(route('enrollment.store'), enrollmentPayload(['psa_bcn' => $value]))
        ->assertSessionHasErrors('psa_bcn');

    expect(Student::query()->count())->toBe(0);
})->with([
    'letters' => ['ABC123'],
    'not applicable' => ['N/A'],
    'too long' => ['123456789012345678901'],
    'leading hyphen' => ['-123'],
]);

/*
|--------------------------------------------------------------------------
| Submission
|--------------------------------------------------------------------------
*/

test('a valid public enrollment creates the student and all detail records', function () {
    $this->post(route('enrollment.store'), enrollmentPayload())
        ->assertRedirect(route('enrollment.success'))
        ->assertSessionHasNoErrors();

    $this->assertDatabaseCount('students', 1);
    $this->assertDatabaseCount('enrollments', 1);
    $this->assertDatabaseCount('enrollment_addresses', 1);
    $this->assertDatabaseCount('enrollment_parents', 1);
    $this->assertDatabaseCount('enrollment_medical', 1);
    $this->assertDatabaseCount('enrollment_special_needs', 1);

    $student = Student::query()->firstOrFail();
    $enrollment = Enrollment::query()->firstOrFail();

    expect($student->first_name)->toBe('Juan')
        ->and($student->last_name)->toBe('Santos')
        ->and($enrollment->student_id)->toBe($student->id)
        ->and($enrollment->school_year)->toBe(config('school.current_school_year'))
        ->and($enrollment->verification)->toBe(VerificationStatus::Processing)
        ->and($enrollment->section_id)->toBeNull()
        ->and($enrollment->encoded_by)->toBeNull();
});

test('server controlled enrollment values cannot be overridden by submitted data', function () {
    $this->post(route('enrollment.store'), enrollmentPayload([
        'school_year' => '1900-1901',
        'verification' => 'VERIFIED',
        'section_id' => 999,
        'encoded_by' => 999,
    ]))
        ->assertRedirect(route('enrollment.success'))
        ->assertSessionHasNoErrors();

    $enrollment = Enrollment::query()->firstOrFail();

    expect($enrollment->school_year)->toBe(config('school.current_school_year'))
        ->and($enrollment->verification)->toBe(VerificationStatus::Processing)
        ->and($enrollment->section_id)->toBeNull()
        ->and($enrollment->encoded_by)->toBeNull();
});

/*
|--------------------------------------------------------------------------
| Required fields
|--------------------------------------------------------------------------
*/

test('required enrollment and personal fields are validated', function () {
    $this->post(route('enrollment.store'), [])
        ->assertSessionHasErrors([
            'grade_level',
            'lrn',
            'first_name',
            'last_name',
            'birth_date',
            'sex',
            'current_municipality',
            'current_province',
            'guardian_first_name',
        ]);

    expect(Student::query()->count())->toBe(0)
        ->and(Enrollment::query()->count())->toBe(0);
});

test('an invalid lrn is rejected', function (string $lrn) {
    $this->post(route('enrollment.store'), enrollmentPayload([
        'lrn' => $lrn,
    ]))
        ->assertSessionHasErrors('lrn');

    expect(Student::query()->count())->toBe(0);
})->with([
    'too short' => '12345678901',
    'too long' => '1234567890123',
    'letters' => '12345678901A',
]);

test('a duplicate lrn is rejected', function () {
    $this->post(route('enrollment.store'), enrollmentPayload())
        ->assertSessionHasNoErrors();

    $this->post(route('enrollment.store'), enrollmentPayload([
        'first_name' => 'Maria',
        'lrn' => '123456789012',
    ]))
        ->assertSessionHasErrors('lrn');

    expect(Student::query()->count())->toBe(1)
        ->and(Enrollment::query()->count())->toBe(1);
});

test('a future birth date is rejected', function () {
    $this->post(route('enrollment.store'), enrollmentPayload([
        'birth_date' => now()->addDay()->toDateString(),
    ]))
        ->assertSessionHasErrors('birth_date');

    expect(Student::query()->count())->toBe(0);
});

test('a complete parent or guardian name is required', function () {
    $this->post(route('enrollment.store'), enrollmentPayload([
        'father_first_name' => 'Pedro',
        'father_last_name' => null,
        'mother_first_name' => null,
        'mother_last_name' => null,
        'guardian_first_name' => null,
        'guardian_last_name' => null,
    ]))
        ->assertSessionHasErrors('guardian_first_name');

    expect(Student::query()->count())->toBe(0);
});

test('the honeypot field must remain empty', function () {
    $this->post(route('enrollment.store'), enrollmentPayload([
        'website' => 'https://spam.example',
    ]))
        ->assertSessionHasErrors('website');

    expect(Student::query()->count())->toBe(0);
});

/*
|--------------------------------------------------------------------------
| Medical and special needs persistence
|--------------------------------------------------------------------------
*/

test('medical and special needs information is saved correctly', function () {
    $this->post(route('enrollment.store'), enrollmentPayload([
        // Section 5: Medical information
        'allergy_medicine' => 'Penicillin',
        'allergy_pollen' => 'Grass pollen',
        'allergy_food' => 'Peanuts',
        'allergy_others' => 'Dust',

        'medical_conditions' => ['ASTHMA', 'SEIZURE'],
        'medical_conditions_others' => 'Seasonal respiratory condition',

        'surgery_date' => '2020-03-01',
        'surgery_hospital' => 'Baguio General Hospital',
        'surgery_body_part' => 'Left arm',

        'medication_type' => 'Inhaler',
        'medication_dosage_schedule' => 'Twice daily',

        'chronic_conditions' => ['DIABETES MELLITUS'],
        'cancer_type' => 'Not applicable',
        'chronic_conditions_others' => 'Additional chronic condition',

        'exposed_to_covid' => '1',
        'pertinent_information' => 'Additional medical information',

        // Section 6: Special needs information
        'diagnosis' => ['ADHD', 'LD'],
        'diagnosis_others' => 'Dyslexia',
        'shpcd_subtype' => 'NONE',
        'vi_subtype' => 'NONE',
        'manifestations' => ['DiRCPAaU'],
        'manifestations_others' => 'Sensory sensitivity',
        'pwd_id_number' => '13-7404-000-0000001',

        'current_address_status' => 'Owned',
        'emergency_contact' => 'MOTHER',
    ]))
        ->assertRedirect(route('enrollment.success'))
        ->assertSessionHasNoErrors();

    $enrollment = Enrollment::query()->firstOrFail();

    $medical = EnrollmentMedical::query()
        ->where('enrollment_id', $enrollment->id)
        ->firstOrFail();

    $specialNeeds = EnrollmentSpecialNeed::query()
        ->where('enrollment_id', $enrollment->id)
        ->firstOrFail();

    // Verify Section 5: Medical information
    expect($medical->allergy_medicine)->toBe('Penicillin')
        ->and($medical->allergy_pollen)->toBe('Grass pollen')
        ->and($medical->allergy_food)->toBe('Peanuts')
        ->and($medical->allergy_others)->toBe('Dust')
        ->and($medical->medical_conditions)->toBe(['ASTHMA', 'SEIZURE'])
        ->and($medical->medical_conditions_others)->toBe('Seasonal respiratory condition')
        ->and($medical->surgery_date->toDateString())->toBe('2020-03-01')
        ->and($medical->surgery_hospital)->toBe('Baguio General Hospital')
        ->and($medical->surgery_body_part)->toBe('Left arm')
        ->and($medical->medication_type)->toBe('Inhaler')
        ->and($medical->medication_dosage_schedule)->toBe('Twice daily')
        ->and($medical->chronic_conditions)->toBe(['DIABETES MELLITUS'])
        ->and($medical->cancer_type)->toBe('Not applicable')
        ->and($medical->chronic_conditions_others)->toBe('Additional chronic condition')
        ->and($medical->exposed_to_covid)->toBeTrue()
        ->and($medical->pertinent_information)->toBe('Additional medical information');

    // Verify Section 6: Special needs information
    expect($specialNeeds->diagnosis)->toBe(['ADHD', 'LD'])
        ->and($specialNeeds->diagnosis_others)->toBe('Dyslexia')
        ->and($specialNeeds->manifestations_others)->toBe('Sensory sensitivity')
        ->and($specialNeeds->shpcd_subtype)->toBe('NONE')
        ->and($specialNeeds->vi_subtype)->toBe('NONE')
        ->and($specialNeeds->manifestations)->toBe(['DiRCPAaU'])
        ->and($specialNeeds->pwd_id_number)->toBe('13-7404-000-0000001')
        ->and($specialNeeds->has_pwd_id)->toBeTrue();
});

/*
|--------------------------------------------------------------------------
| Enrollment transaction rollback
|--------------------------------------------------------------------------
*/

test('the entire enrollment is rolled back when saving special needs fails', function () {
    DB::statement(<<<'SQL'
        CREATE TRIGGER fail_enrollment_special_needs_insert
        BEFORE INSERT ON enrollment_special_needs
        BEGIN
            SELECT RAISE(ABORT, 'Simulated special needs insert failure');
        END;
    SQL);

    // The exception must escape the request so the test can verify it.
    expect(fn () => $this
        ->withoutExceptionHandling()
        ->post('/enroll', enrollmentPayload())
    )->toThrow(QueryException::class);

    // Every record created earlier in the transaction must be rolled back.
    expect(DB::table('students')->count())->toBe(0);
    expect(DB::table('enrollments')->count())->toBe(0);
    expect(DB::table('enrollment_addresses')->count())->toBe(0);
    expect(DB::table('enrollment_parents')->count())->toBe(0);
    expect(DB::table('enrollment_medical')->count())->toBe(0);
    expect(DB::table('enrollment_special_needs')->count())->toBe(0);
});

/*
|--------------------------------------------------------------------------
| PWD ID number
|--------------------------------------------------------------------------
*/

test('a learner with no PWD ID number is enrolled and recorded as having no PWD ID', function (?string $blank) {
    $this->post(route('enrollment.store'), enrollmentPayload(['pwd_id_number' => $blank]))
        ->assertRedirect(route('enrollment.success'))
        ->assertSessionHasNoErrors();

    $specialNeeds = EnrollmentSpecialNeed::query()->firstOrFail();

    expect($specialNeeds->pwd_id_number)->toBeNull()
        ->and($specialNeeds->has_pwd_id)->toBeFalse();
})->with([
    'blank' => [''],
    'missing' => [null],
]);

test('a malformed PWD ID number is rejected and nothing is saved', function (mixed $value) {
    $this->post(route('enrollment.store'), enrollmentPayload(['pwd_id_number' => $value]))
        ->assertSessionHasErrors('pwd_id_number');

    expect(Enrollment::query()->count())->toBe(0)
        ->and(EnrollmentSpecialNeed::query()->count())->toBe(0);
})->with([
    'no hyphens' => ['1374040000000001'],
    'too short' => ['13-7404-000-000001'],
    'too long' => ['13-7404-000-00000011'],
    'letters' => ['13-7404-000-000000A'],
    'wrong grouping' => ['137-404-000-0000001'],
    'text' => ['I have one'],
    'array' => [['13-7404-000-0000001']],
]);

/*
|--------------------------------------------------------------------------
| Choices match the verification edit form
|--------------------------------------------------------------------------
*/

test('the enrollment form offers the same choices as the verification edit form', function () {
    $edit = EnrollmentOptions::choices(Enrollment::factory()->create());

    $this->get(route('enrollment.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('enrollment/Create')
            ->where('options.address_status', $edit['address_status'])
            ->where('options.emergency_contact', $edit['emergency_contact'])
            ->where('options.medical_conditions', $edit['medical_conditions'])
            ->where('options.chronic_conditions', $edit['chronic_conditions'])
            ->where('options.diagnosis', $edit['diagnosis'])
            ->where('options.shpcd_subtype', $edit['shpcd_subtype'])
            ->where('options.vi_subtype', $edit['vi_subtype'])
            ->where('options.manifestations', $edit['manifestations']));
});

test('a value outside the shared choices is rejected and nothing is saved', function (string $field, mixed $value) {
    $this->post(route('enrollment.store'), enrollmentPayload([$field => $value]))
        ->assertSessionHasErrors();

    expect(Enrollment::query()->count())->toBe(0);
})->with([
    'old address status' => ['current_address_status', 'RENTED'],
    'old permanent address status' => ['permanent_address_status', 'SHARED'],
    'phone number as emergency contact' => ['emergency_contact', '0917123456'],
    'old medical condition' => ['medical_conditions', ['Asthma']],
    'old chronic condition' => ['chronic_conditions', ['Cancer']],
    'free-text diagnosis' => ['diagnosis', ['Something else']],
    'free-text SHP/CD type' => ['shpcd_subtype', 'Whatever'],
    'free-text VI type' => ['vi_subtype', 'Whatever'],
    'free-text manifestation' => ['manifestations', ['Difficulty concentrating']],
]);

test('diagnosis and manifestation "others" text is limited to 100 characters', function (string $field) {
    $this->post(route('enrollment.store'), enrollmentPayload([$field => str_repeat('x', 101)]))
        ->assertSessionHasErrors($field);

    expect(Enrollment::query()->count())->toBe(0);
})->with(['diagnosis_others', 'manifestations_others']);
