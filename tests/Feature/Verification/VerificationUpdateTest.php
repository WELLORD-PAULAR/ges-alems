<?php

use App\Enums\GradeLevel;
use App\Enums\VerificationStatus;
use App\Models\AuditLog;
use App\Models\Enrollment;
use App\Models\EnrollmentAddress;
use App\Models\EnrollmentMedical;
use App\Models\EnrollmentParent;
use App\Models\EnrollmentSpecialNeed;
use App\Models\MotherTongue;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

require_once __DIR__.'/Helpers.php';

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
    $this->teacher = User::factory()->teacher()->create();
});

/*
|--------------------------------------------------------------------------
| The edit page
|--------------------------------------------------------------------------
*/

test('the edit page carries every group, and an admin can change the status', function () {
    $enrollment = Enrollment::factory()->create(['verification' => VerificationStatus::Processing]);
    EnrollmentAddress::factory()->create(['enrollment_id' => $enrollment->id, 'current_street_name' => 'Main Street']);
    EnrollmentParent::factory()->create(['enrollment_id' => $enrollment->id, 'father_last_name' => 'Cruz']);
    EnrollmentMedical::factory()->create(['enrollment_id' => $enrollment->id, 'medical_conditions' => ['ASTHMA']]);
    EnrollmentSpecialNeed::factory()->create(['enrollment_id' => $enrollment->id, 'diagnosis' => ['ADHD']]);

    $this->actingAs($this->admin)
        ->get(route('verification.edit', $enrollment))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('verification/Edit')
            ->where('canChangeStatus', true)
            ->where('enrollment.values.student.last_name', $enrollment->student->last_name)
            ->where('enrollment.values.enrollment.grade_level', $enrollment->grade_level->value)
            ->where('enrollment.values.address.current_street_name', 'Main Street')
            ->where('enrollment.values.parents.father_last_name', 'Cruz')
            ->where('enrollment.values.medical.medical_conditions', ['ASTHMA'])
            ->where('enrollment.values.special_needs.diagnosis', ['ADHD'])
            // The current status first, then the ones it may move to.
            ->where('statusOptions', fn ($options) => collect($options)->pluck('value')->all() === [
                'PROCESSING', 'VERIFIED', 'REJECTED', 'WITHDRAWN', 'TRANSFERRED_IN', 'DROPPED',
            ]));
});

test('a teacher sees the page but is not offered any status choices', function () {
    $enrollment = Enrollment::factory()->create();
    assignTeacherToEnrollment($this->teacher, $enrollment);

    $this->actingAs($this->teacher)
        ->get(route('verification.edit', $enrollment))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('canChangeStatus', false)
            ->where('statusOptions', []));
});

test('opening an enrollment edit logs access to medical and special-needs data', function () {
    $enrollment = Enrollment::factory()->create();
    assignTeacherToEnrollment($this->teacher, $enrollment);

    $this->actingAs($this->teacher)
        ->get(route('verification.edit', $enrollment))
        ->assertOk();

    $log = AuditLog::query()->sole();

    expect($log->user_id)->toBe($this->teacher->id)
        ->and($log->enrollment_id)->toBe($enrollment->id)
        ->and($log->event)->toBe(AuditLog::EVENT_MEDICAL_DATA_VIEWED)
        ->and($log->meta['access_point'])->toBe('verification.edit');
});

test('a teacher cannot view or update an enrollment outside assigned sections', function () {
    $enrollment = Enrollment::factory()->create();

    $this->actingAs($this->teacher)
        ->get(route('verification.edit', $enrollment))
        ->assertForbidden();

    $this->actingAs($this->teacher)
        ->put(route('verification.update', $enrollment), verifPayload($enrollment))
        ->assertForbidden();

    expect(AuditLog::query()->count())->toBe(0);
});

test('groups with no record yet still open with empty values', function () {
    $enrollment = Enrollment::factory()->create();

    $this->actingAs($this->admin)
        ->get(route('verification.edit', $enrollment))
        ->assertInertia(fn (Assert $page) => $page
            ->where('enrollment.values.address.current_street_name', null)
            ->where('enrollment.values.medical.medical_conditions', [])
            ->where('enrollment.values.medical.exposed_to_covid', false)
            ->where('enrollment.values.special_needs.pwd_id_number', null));
});

test('a value an old record already holds is offered as a choice instead of being lost', function () {
    $enrollment = Enrollment::factory()->create();
    EnrollmentMedical::factory()->create([
        'enrollment_id' => $enrollment->id,
        'chronic_conditions' => ['TUBERCOLOSIS', 'SOMETHING THE OLD FORM ALLOWED'],
    ]);

    $this->actingAs($this->admin)
        ->get(route('verification.edit', $enrollment))
        ->assertInertia(fn (Assert $page) => $page
            ->where('choices.chronic_conditions', fn ($choices) => collect($choices)->pluck('value')->contains('SOMETHING THE OLD FORM ALLOWED')
                && collect($choices)->pluck('label', 'value')->get('TUBERCOLOSIS') === 'Tuberculosis'));
});

/*
|--------------------------------------------------------------------------
| Editing the student and the enrollment
|--------------------------------------------------------------------------
*/

test('teachers and admins can both save the student and enrollment details', function (string $role) {
    $user = $role === 'admin' ? $this->admin : $this->teacher;
    $enrollment = Enrollment::factory()->create(['grade_level' => GradeLevel::Grade3]);

    if ($role === 'teacher') {
        assignTeacherToEnrollment($user, $enrollment);
    }

    $this->actingAs($user)
        ->put(route('verification.update', $enrollment), verifPayload($enrollment, [
            'student' => ['first_name' => 'Anna', 'middle_name' => 'Dela', 'sex' => 'FEMALE', 'birth_date' => '2015-03-01'],
            'enrollment' => ['grade_level' => '4', 'lrn' => '123456789012'],
        ]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(
            $role === 'teacher'
                ? route('verification.index')
                : route('verification.edit', $enrollment),
        );

    $student = $enrollment->student->refresh();
    $enrollment->refresh();

    expect($student->first_name)->toBe('Anna')
        ->and($student->middle_name)->toBe('Dela')
        ->and($student->sex->value)->toBe('FEMALE')
        ->and($student->birth_date?->format('Y-m-d'))->toBe('2015-03-01')
        ->and($enrollment->grade_level)->toBe(GradeLevel::Grade4)
        ->and($enrollment->lrn)->toBe('123456789012');
})->with(['admin', 'teacher']);

test('a blank value clears the field, which the old app could not do', function () {
    $enrollment = Enrollment::factory()->create(['lrn' => '123456789012']);
    $enrollment->student->update(['middle_name' => 'Dela', 'extension' => 'Jr.']);

    $this->actingAs($this->admin)
        ->put(route('verification.update', $enrollment), verifPayload($enrollment, [
            'student' => ['middle_name' => '', 'extension' => null],
            'enrollment' => ['lrn' => ''],
        ]))
        ->assertSessionHasNoErrors();

    expect($enrollment->student->refresh()->middle_name)->toBeNull()
        ->and($enrollment->student->extension)->toBeNull()
        ->and($enrollment->refresh()->lrn)->toBeNull();
});

test('learning modality is saved as a list and can be emptied', function () {
    $enrollment = Enrollment::factory()->create(['learning_modality' => ['ONLINE']]);

    $this->actingAs($this->admin)
        ->put(route('verification.update', $enrollment), verifPayload($enrollment, [
            'enrollment' => ['learning_modality' => ['MODULAR (PRINT)', 'HOMESCHOOLING']],
        ]))
        ->assertSessionHasNoErrors();

    expect($enrollment->refresh()->learning_modality)->toBe(['MODULAR (PRINT)', 'HOMESCHOOLING']);

    $this->put(route('verification.update', $enrollment), verifPayload($enrollment, [
        'enrollment' => ['learning_modality' => []],
    ]))->assertSessionHasNoErrors();

    expect($enrollment->refresh()->learning_modality)->toBe([]);
});

test('the required fields cannot be left empty', function () {
    $enrollment = Enrollment::factory()->create();

    $this->actingAs($this->admin)
        ->put(route('verification.update', $enrollment), verifPayload($enrollment, [
            'student' => ['last_name' => '', 'first_name' => ''],
            'enrollment' => ['grade_level' => '', 'school_year' => ''],
        ]))
        ->assertSessionHasErrors(['student.last_name', 'student.first_name', 'enrollment.grade_level', 'enrollment.school_year']);
});

test('both the student and the enrollment groups must be sent', function () {
    $enrollment = Enrollment::factory()->create();

    $this->actingAs($this->admin)
        ->put(route('verification.update', $enrollment), [])
        ->assertSessionHasErrors(['student', 'enrollment']);
});

test('bad values are rejected', function (array $override, string $errorKey) {
    $enrollment = Enrollment::factory()->create();

    $this->actingAs($this->admin)
        ->put(route('verification.update', $enrollment), verifPayload($enrollment, $override))
        ->assertSessionHasErrors($errorKey);
})->with([
    'LRN with letters' => [['enrollment' => ['lrn' => '12345abc']], 'enrollment.lrn'],
    'LRN too long' => [['enrollment' => ['lrn' => '1234567890123']], 'enrollment.lrn'],
    'unknown grade' => [['enrollment' => ['grade_level' => '7']], 'enrollment.grade_level'],
    'bad school year' => [['enrollment' => ['school_year' => '2026-2028']], 'enrollment.school_year'],
    'unknown sex' => [['student' => ['sex' => 'X']], 'student.sex'],
    'future birth date' => [['student' => ['birth_date' => '2999-01-01']], 'student.birth_date'],
    'not a date' => [['student' => ['birth_date' => 'yesterday-ish']], 'student.birth_date'],
    'unknown mother tongue' => [['student' => ['mother_tongue_id' => 99999]], 'student.mother_tongue_id'],
    'unknown classification' => [['enrollment' => ['learning_classification' => 'MAYBE']], 'enrollment.learning_classification'],
    'unknown modality' => [['enrollment' => ['learning_modality' => ['TELEPATHY']]], 'enrollment.learning_modality.0'],
    'school ID with letters' => [['enrollment' => ['last_school_id' => 'AB123']], 'enrollment.last_school_id'],
    'name too long' => [['student' => ['last_name' => str_repeat('a', 51)]], 'student.last_name'],
]);

test('a real mother tongue is accepted', function () {
    $enrollment = Enrollment::factory()->create();
    $tongue = MotherTongue::factory()->create();

    $this->actingAs($this->admin)
        ->put(route('verification.update', $enrollment), verifPayload($enrollment, [
            'student' => ['mother_tongue_id' => $tongue->id],
        ]))
        ->assertSessionHasNoErrors();

    expect($enrollment->student->refresh()->mother_tongue_id)->toBe($tongue->id);
});

test('a student cannot have two enrollments in the same school year', function () {
    $first = Enrollment::factory()->create(['school_year' => '2025-2026']);
    $second = Enrollment::factory()->create(['student_id' => $first->student_id, 'school_year' => '2026-2027']);

    $this->actingAs($this->admin);

    $this->put(route('verification.update', $second), verifPayload($second, [
        'enrollment' => ['school_year' => '2025-2026'],
    ]))->assertSessionHasErrors('enrollment.school_year');

    expect($second->refresh()->school_year)->toBe('2026-2027');

    // Keeping its own school year is not a clash.
    $this->put(route('verification.update', $second), verifPayload($second))
        ->assertSessionHasNoErrors();
});

/*
|--------------------------------------------------------------------------
| The address, parents, medical and special-needs records
|--------------------------------------------------------------------------
*/

test('an existing record is updated, and a group that is sent replaces its fields', function () {
    $enrollment = Enrollment::factory()->create();
    EnrollmentAddress::factory()->create([
        'enrollment_id' => $enrollment->id,
        'current_barangay' => 'Barangay 5',
        'current_street_name' => 'Old Street',
    ]);

    $this->actingAs($this->admin)
        ->put(route('verification.update', $enrollment), verifPayload($enrollment, [
            'address' => ['current_street_name' => 'New Street', 'current_address_status' => 'Owned'],
        ]))
        ->assertSessionHasNoErrors();

    $address = $enrollment->address()->firstOrFail();

    expect($address->current_street_name)->toBe('New Street')
        ->and($address->current_address_status)->toBe('Owned')
        // Not sent, so cleared: the group is replaced as a whole.
        ->and($address->current_barangay)->toBeNull()
        ->and(EnrollmentAddress::query()->count())->toBe(1);
});

test('a group that is not sent is left alone', function () {
    $enrollment = Enrollment::factory()->create();
    EnrollmentAddress::factory()->create(['enrollment_id' => $enrollment->id, 'current_street_name' => 'Keep Me']);

    $this->actingAs($this->admin)
        ->put(route('verification.update', $enrollment), verifPayload($enrollment))
        ->assertSessionHasNoErrors();

    expect($enrollment->address()->firstOrFail()->current_street_name)->toBe('Keep Me');
});

test('a missing record is created when the group has something in it', function () {
    $enrollment = Enrollment::factory()->create();

    $this->actingAs($this->admin)
        ->put(route('verification.update', $enrollment), verifPayload($enrollment, [
            'address' => ['current_street_name' => 'Main Street', 'permanent_country' => 'Philippines'],
            'parents' => ['mother_first_name' => 'Maria', 'emergency_contact' => 'MOTHER'],
            'medical' => ['allergy_food' => 'Peanuts'],
            'special_needs' => ['shpcd_subtype' => 'NONE', 'diagnosis' => ['ADHD']],
        ]))
        ->assertSessionHasNoErrors();

    expect($enrollment->address()->firstOrFail()->current_street_name)->toBe('Main Street')
        ->and($enrollment->parents()->firstOrFail()->mother_first_name)->toBe('Maria')
        ->and($enrollment->medical()->firstOrFail()->allergy_food)->toBe('Peanuts')
        ->and($enrollment->specialNeeds()->firstOrFail()->diagnosis)->toBe(['ADHD']);
});

test('an empty group does not create an empty record', function () {
    $enrollment = Enrollment::factory()->create();

    $this->actingAs($this->admin)
        ->put(route('verification.update', $enrollment), verifPayload($enrollment, [
            'address' => ['current_street_name' => '', 'permanent_country' => null],
            'parents' => [],
            'medical' => ['medical_conditions' => [], 'exposed_to_covid' => '0'],
            'special_needs' => ['diagnosis' => [], 'pwd_id_number' => ''],
        ]))
        ->assertSessionHasNoErrors();

    expect(EnrollmentAddress::query()->count())->toBe(0)
        ->and(EnrollmentParent::query()->count())->toBe(0)
        ->and(EnrollmentMedical::query()->count())->toBe(0)
        ->and(EnrollmentSpecialNeed::query()->count())->toBe(0);
});

test('medical lists, dates and yes/no answers are saved in their stored shapes', function () {
    $enrollment = Enrollment::factory()->create();

    $this->actingAs($this->admin)
        ->put(route('verification.update', $enrollment), verifPayload($enrollment, [
            'medical' => [
                'medical_conditions' => ['ASTHMA', 'SEIZURE'],
                'chronic_conditions' => ['DIABETES MELLITUS'],
                'surgery_date' => '2024-05-01',
                'exposed_to_covid' => '1',
            ],
            'special_needs' => ['pwd_id_number' => '13-7404-000-0000001', 'manifestations' => ['DiS']],
        ]))
        ->assertSessionHasNoErrors();

    $medical = $enrollment->medical()->firstOrFail();

    expect($medical->medical_conditions)->toBe(['ASTHMA', 'SEIZURE'])
        ->and($medical->chronic_conditions)->toBe(['DIABETES MELLITUS'])
        ->and($medical->surgery_date?->format('Y-m-d'))->toBe('2024-05-01')
        ->and($medical->exposed_to_covid)->toBeTrue()
        ->and($enrollment->specialNeeds()->firstOrFail()->pwd_id_number)->toBe('13-7404-000-0000001')
        ->and($enrollment->specialNeeds()->firstOrFail()->has_pwd_id)->toBeTrue();
});

test('a choice that is not on the list is rejected', function (string $group, string $field, mixed $value, string $errorKey) {
    $enrollment = Enrollment::factory()->create();

    $this->actingAs($this->admin)
        ->put(route('verification.update', $enrollment), verifPayload($enrollment, [$group => [$field => $value]]))
        ->assertSessionHasErrors($errorKey);
})->with([
    'medical condition' => ['medical', 'medical_conditions', ['NOT A CONDITION'], 'medical.medical_conditions.0'],
    'chronic condition' => ['medical', 'chronic_conditions', ['NOPE'], 'medical.chronic_conditions.0'],
    'diagnosis' => ['special_needs', 'diagnosis', ['MAGIC'], 'special_needs.diagnosis.0'],
    'manifestation' => ['special_needs', 'manifestations', ['MAGIC'], 'special_needs.manifestations.0'],
    'emergency contact' => ['parents', 'emergency_contact', 'UNCLE', 'parents.emergency_contact'],
    'address status' => ['address', 'current_address_status', 'Squatting', 'address.current_address_status'],
    'SHP/CD type' => ['special_needs', 'shpcd_subtype', 'MAYBE', 'special_needs.shpcd_subtype'],
    'answer that is not yes or no' => ['medical', 'exposed_to_covid', 'perhaps', 'medical.exposed_to_covid'],
    'zip code too long' => ['address', 'current_zip_code', '12345678901', 'address.current_zip_code'],
]);

test('a value an old record already holds can be saved back unchanged', function () {
    $enrollment = Enrollment::factory()->create();
    EnrollmentMedical::factory()->create([
        'enrollment_id' => $enrollment->id,
        'chronic_conditions' => ['TUBERCOLOSIS', 'SOMETHING THE OLD FORM ALLOWED'],
    ]);

    $this->actingAs($this->admin)
        ->put(route('verification.update', $enrollment), verifPayload($enrollment, [
            'medical' => ['chronic_conditions' => ['TUBERCOLOSIS', 'SOMETHING THE OLD FORM ALLOWED']],
        ]))
        ->assertSessionHasNoErrors();

    expect($enrollment->medical()->firstOrFail()->chronic_conditions)
        ->toBe(['TUBERCOLOSIS', 'SOMETHING THE OLD FORM ALLOWED']);
});

test('nothing is saved when any part of the form is invalid', function () {
    $enrollment = Enrollment::factory()->create();
    $original = $enrollment->student->first_name;

    $this->actingAs($this->admin)
        ->put(route('verification.update', $enrollment), verifPayload($enrollment, [
            'student' => ['first_name' => 'Changed'],
            'address' => ['current_zip_code' => '12345678901'],
        ]))
        ->assertSessionHasErrors('address.current_zip_code');

    expect($enrollment->student->refresh()->first_name)->toBe($original)
        ->and(EnrollmentAddress::query()->count())->toBe(0);
});

test('only a well-formed PWD ID number can be saved, and the flag follows it', function () {
    $enrollment = Enrollment::factory()->create();

    $this->actingAs($this->admin)
        ->put(route('verification.update', $enrollment), verifPayload($enrollment, [
            'special_needs' => ['pwd_id_number' => '1374040000000001'],
        ]))
        ->assertSessionHasErrors('special_needs.pwd_id_number');

    expect(EnrollmentSpecialNeed::query()->count())->toBe(0);

    $this->actingAs($this->admin)
        ->put(route('verification.update', $enrollment), verifPayload($enrollment, [
            'special_needs' => ['pwd_id_number' => '13-7404-000-0000001'],
        ]))
        ->assertSessionHasNoErrors();

    expect($enrollment->specialNeeds()->firstOrFail())
        ->pwd_id_number->toBe('13-7404-000-0000001')
        ->has_pwd_id->toBeTrue();

    // Clearing the number clears the flag.
    $this->actingAs($this->admin)
        ->put(route('verification.update', $enrollment), verifPayload($enrollment, [
            'special_needs' => ['pwd_id_number' => ''],
        ]))
        ->assertSessionHasNoErrors();

    expect($enrollment->specialNeeds()->firstOrFail())
        ->pwd_id_number->toBeNull()
        ->has_pwd_id->toBeFalse();
});

test('a legacy record flagged as having a PWD ID but with no number keeps its flag when saved', function () {
    $enrollment = Enrollment::factory()->create();
    EnrollmentSpecialNeed::factory()->create(['enrollment_id' => $enrollment->id, 'has_pwd_id' => true]);

    $this->actingAs($this->admin)
        ->put(route('verification.update', $enrollment), verifPayload($enrollment, [
            'special_needs' => ['pwd_id_number' => ''],
        ]))
        ->assertSessionHasNoErrors();

    expect($enrollment->specialNeeds()->firstOrFail()->has_pwd_id)->toBeTrue();
});

test('diagnosis and manifestation "others" text is saved and limited to 100 characters', function () {
    $enrollment = Enrollment::factory()->create();

    $this->actingAs($this->admin)
        ->put(route('verification.update', $enrollment), verifPayload($enrollment, [
            'special_needs' => ['diagnosis_others' => 'Dyslexia', 'manifestations_others' => 'Sensory sensitivity'],
        ]))
        ->assertSessionHasNoErrors();

    expect($enrollment->specialNeeds()->firstOrFail())
        ->diagnosis_others->toBe('Dyslexia')
        ->manifestations_others->toBe('Sensory sensitivity');

    $this->actingAs($this->admin)
        ->put(route('verification.update', $enrollment), verifPayload($enrollment, [
            'special_needs' => ['diagnosis_others' => str_repeat('x', 101)],
        ]))
        ->assertSessionHasErrors('special_needs.diagnosis_others');
});
