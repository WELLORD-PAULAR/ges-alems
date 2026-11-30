<?php

use App\Enums\VerificationStatus;
use App\Models\Enrollment;
use App\Models\Student;
use Inertia\Testing\AssertableInertia as Assert;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;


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
            ->component('enrollment/Success'));
});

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

it('rolls back the entire enrollment when saving special needs fails', function () {
    // Simulate a database failure when inserting special needs.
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