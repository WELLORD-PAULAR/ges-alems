<?php

use App\Models\AuditLog;
use App\Models\Enrollment;
use App\Models\IndigenousGroup;
use App\Models\MotherTongue;
use App\Models\Religion;
use App\Models\Section;
use App\Models\Student;
use App\Models\User;
use Carbon\Carbon;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
    $this->year = (string) config('school.current_school_year');
});

test('guests cannot access the masterlist', function () {
    $this->get(route('admin.masterlist.index'))
        ->assertRedirect(route('login'));

    $this->get(route('admin.masterlist.download', [
        'school_year' => $this->year,
        'columns' => ['student.first_name'],
    ]))->assertRedirect(route('login'));
});

test('teachers cannot access the masterlist', function () {
    $teacher = User::factory()->teacher()->create();

    $this->actingAs($teacher)
        ->get(route('admin.masterlist.index'))
        ->assertForbidden();

    $this->actingAs($teacher)
        ->get(route('admin.masterlist.download', [
            'school_year' => $this->year,
            'columns' => ['student.first_name'],
        ]))
        ->assertForbidden();
});

test('admin can view the masterlist with grouped columns and default selections', function () {
    $response = $this->actingAs($this->admin)
        ->get(route('admin.masterlist.index'))
        ->assertOk()
        ->assertViewIs('admin.masterlist.index');

    $summary = $response->viewData('summary');

    expect(count($response->viewData('columnGroups')))->toBe(7)
        ->and($summary['total'])->toBe(0)
        ->and($summary['fourPsBeneficiaries'])->toBe(0)
        ->and($response->viewData('defaultColumns'))->not->toBeEmpty();
});

test('summary counts lookup categories and includes students with an unspecified sex', function () {
    $motherTongue = MotherTongue::factory()->create([
        'name' => 'Ilocano',
    ]);

    $religion = Religion::factory()->create([
        'name' => 'Christian',
    ]);

    $indigenousGroup = IndigenousGroup::factory()->create([
        'name' => 'Igorot',
    ]);

    $maleStudent = Student::factory()->male()->create([
        'mother_tongue_id' => $motherTongue->id,
        'religion_id' => $religion->id,
        'indigenous_group_id' => $indigenousGroup->id,
    ]);

    $femaleStudent = Student::factory()->female()->create([
        'mother_tongue_id' => $motherTongue->id,
        'religion_id' => $religion->id,
        'indigenous_group_id' => $indigenousGroup->id,
    ]);

    $unspecifiedSexStudent = Student::factory()->create([
        'sex' => null,
        'mother_tongue_id' => $motherTongue->id,
        'religion_id' => $religion->id,
        'indigenous_group_id' => $indigenousGroup->id,
    ]);

    Enrollment::factory()->create([
        'student_id' => $maleStudent->id,
        'school_year' => $this->year,
        'four_ps_household_number' => '4PS-001',
    ]);

    Enrollment::factory()->create([
        'student_id' => $femaleStudent->id,
        'school_year' => $this->year,
        'four_ps_household_number' => '4PS-002',
    ]);

    Enrollment::factory()->create([
        'student_id' => $unspecifiedSexStudent->id,
        'school_year' => $this->year,
        'four_ps_household_number' => null,
    ]);

    $response = $this->actingAs($this->admin)
        ->get(route('admin.masterlist.index'))
        ->assertOk();

    $summary = $response->viewData('summary');

    expect($summary['total'])->toBe(3)
        ->and($summary['fourPsBeneficiaries'])->toBe(2)
        ->and($summary['indigenousGroups'][0]['name'])->toBe('Igorot')
        ->and($summary['indigenousGroups'][0]['male'])->toBe(1)
        ->and($summary['indigenousGroups'][0]['female'])->toBe(1)
        ->and($summary['indigenousGroups'][0]['total'])->toBe(3)
        ->and($summary['motherTongues'][0]['name'])->toBe('Ilocano')
        ->and($summary['motherTongues'][0]['total'])->toBe(3)
        ->and($summary['religions'][0]['name'])->toBe('Christian')
        ->and($summary['religions'][0]['total'])->toBe(3);
});

test('section filter limits masterlist summary totals', function () {
    $firstSection = Section::factory()
        ->forSchoolYear($this->year)
        ->create(['name' => 'Section A']);

    $secondSection = Section::factory()
        ->forSchoolYear($this->year)
        ->create(['name' => 'Section B']);

    $firstStudent = Student::factory()->male()->create();
    $secondStudent = Student::factory()->female()->create();

    Enrollment::factory()->create([
        'student_id' => $firstStudent->id,
        'school_year' => $this->year,
        'section_id' => $firstSection->id,
        'four_ps_household_number' => '4PS-001',
    ]);

    Enrollment::factory()->create([
        'student_id' => $secondStudent->id,
        'school_year' => $this->year,
        'section_id' => $secondSection->id,
        'four_ps_household_number' => null,
    ]);

    $response = $this->actingAs($this->admin)
        ->get(route('admin.masterlist.index', [
            'school_year' => $this->year,
            'section_id' => $firstSection->id,
        ]))
        ->assertOk();

    $summary = $response->viewData('summary');

    expect($response->viewData('sectionId'))->toBe((int) $firstSection->id)
        ->and($summary['total'])->toBe(1)
        ->and($summary['fourPsBeneficiaries'])->toBe(1);
});

test('admin can download a filtered CSV with lookup names and enrollment creation date', function () {
    $motherTongue = MotherTongue::factory()->create([
        'name' => 'Ilocano',
    ]);

    $religion = Religion::factory()->create([
        'name' => 'Christian',
    ]);

    $indigenousGroup = IndigenousGroup::factory()->create([
        'name' => 'Igorot',
    ]);

    $section = Section::factory()
        ->forSchoolYear($this->year)
        ->create(['name' => 'Grade 1 - A']);

    $student = Student::factory()->male()->create([
        'first_name' => 'Juan',
        'last_name' => 'Dela Cruz',
        'mother_tongue_id' => $motherTongue->id,
        'religion_id' => $religion->id,
        'indigenous_group_id' => $indigenousGroup->id,
    ]);

    $enrollment = Enrollment::factory()->create([
        'student_id' => $student->id,
        'school_year' => $this->year,
        'section_id' => $section->id,
        'four_ps_household_number' => '4PS-123',
    ]);

    $enrollment->forceFill([
        'created_at' => Carbon::parse('2026-08-01 09:30:00'),
        'updated_at' => Carbon::parse('2026-12-01 15:45:00'),
    ])->saveQuietly();

    $columns = [
        'student.first_name',
        'student.mother_tongue',
        'student.religion',
        'student.indigenous_group',
        'enrollment.section',
        'enrollment.four_ps_household_number',
        'enrollment.created_at',
    ];

    $response = $this->actingAs($this->admin)
        ->get(route('admin.masterlist.download', [
            'school_year' => $this->year,
            'section_id' => $section->id,
            'columns' => $columns,
        ]));

    $response->assertOk();

    expect($response->headers->get('content-type'))
        ->toContain('text/csv');

    expect($response->headers->get('content-disposition'))
        ->toContain('masterlist_'.$this->year.'_');

    $csv = $response->streamedContent();

    expect($csv)->toContain("\xEF\xBB\xBF");

    $csv = preg_replace('/^\xEF\xBB\xBF/', '', $csv);

    $lines = preg_split('/\r\n|\r|\n/', trim($csv));

    $headers = str_getcsv($lines[0]);
    $values = str_getcsv($lines[1]);

    expect($headers)->toBe([
        'First Name',
        'Mother Tongue',
        'Religion',
        'Indigenous Group',
        'Section',
        '4Ps Household Number',
        'Enrollment Date',
    ]);

    expect($values)->toBe([
        'Juan',
        'Ilocano',
        'Christian',
        'Igorot',
        'Grade 1 - A',
        '4PS-123',
        '2026-08-01 09:30:00',
    ]);
});

test('CSV download rejects columns outside the server whitelist', function () {
    $this->actingAs($this->admin)
        ->get(route('admin.masterlist.download', [
            'school_year' => $this->year,
            'columns' => ['students.password'],
        ]))
        ->assertSessionHasErrors('columns.0');
});

test('CSV download rejects a section from another school year', function () {
    $otherYearSection = Section::factory()
        ->forSchoolYear('2025-2026')
        ->create();

    $this->actingAs($this->admin)
        ->get(route('admin.masterlist.download', [
            'school_year' => $this->year,
            'section_id' => $otherYearSection->id,
            'columns' => ['student.first_name'],
        ]))
        ->assertUnprocessable();
});

test('CSV export protects spreadsheet formulas from execution', function () {
    $student = Student::factory()->create([
        'first_name' => '=1+1',
    ]);

    Enrollment::factory()->create([
        'student_id' => $student->id,
        'school_year' => $this->year,
    ]);

    $response = $this->actingAs($this->admin)
        ->get(route('admin.masterlist.download', [
            'school_year' => $this->year,
            'columns' => ['student.first_name'],
        ]));

    $response->assertOk();

    $csv = preg_replace('/^\xEF\xBB\xBF/', '', $response->streamedContent());
    $lines = preg_split('/\r\n|\r|\n/', trim($csv));

    expect(str_getcsv($lines[1]))->toBe(["'=1+1"]);
});

test('CSV exports log access when medical or special-needs columns are selected', function () {
    $this->actingAs($this->admin)
        ->get(route('admin.masterlist.download', [
            'school_year' => $this->year,
            'columns' => ['medical.allergy_food', 'special_needs.diagnosis'],
        ]))
        ->assertOk();

    $log = AuditLog::query()->sole();

    expect($log->user_id)->toBe($this->admin->id)
        ->and($log->enrollment_id)->toBeNull()
        ->and($log->event)->toBe(AuditLog::EVENT_MEDICAL_DATA_VIEWED)
        ->and($log->meta['access_point'])->toBe('admin.masterlist.download')
        ->and($log->meta['columns'])->toBe(['medical.allergy_food', 'special_needs.diagnosis']);
});
