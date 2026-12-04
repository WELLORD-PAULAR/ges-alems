<?php

use App\Enums\GradeLevel;
use App\Enums\Sex;
use App\Enums\VerificationStatus;
use App\Http\Controllers\VerificationController;
use App\Models\Enrollment;
use App\Models\Section;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\TeacherAssignment;
use App\Models\User;
use Illuminate\Testing\TestResponse;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
    $this->teacher = User::factory()->teacher()->create();
});

/**
 * @param  array<string, mixed>  $enrollment
 * @param  array<string, mixed>  $student
 */
function verifEnrollment(string $first, string $last, GradeLevel $grade = GradeLevel::Grade3, array $enrollment = [], array $student = []): Enrollment
{
    return Enrollment::factory()
        ->for(Student::factory()->state(array_merge([
            'first_name' => $first,
            'last_name' => $last,
            'middle_name' => null,
            'extension' => null,
        ], $student)))
        ->create(array_merge(['grade_level' => $grade], $enrollment));
}

/**
 * The enrollment ids on the page, in the order shown.
 *
 * @return list<int>
 */
function verifRowIds(TestResponse $response): array
{
    return collect($response->viewData('enrollments'))->pluck('id')->all();
}

/*
|--------------------------------------------------------------------------
| Access
|--------------------------------------------------------------------------
*/

test('guests are redirected to the login page', function () {
    $enrollment = Enrollment::factory()->create();

    $this->get(route('verification.index'))->assertRedirect(route('login'));
    $this->get(route('verification.edit', $enrollment))->assertRedirect(route('login'));
    $this->put(route('verification.update', $enrollment), [])->assertRedirect(route('login'));
});

test('both admins and teachers can open the list', function () {
    $this->actingAs($this->admin)->get(route('verification.index'))->assertOk();
    $this->actingAs($this->teacher)->get(route('verification.index'))->assertOk();
});

test('teacher list only includes enrollments from assigned sections', function () {
    $teacher = Teacher::factory()->create(['user_id' => $this->teacher->id]);
    $section = Section::factory()->forGrade(GradeLevel::Grade3)->create();
    $assigned = verifEnrollment('Assigned', 'Student', GradeLevel::Grade3, [
        'section_id' => $section->id,
    ]);
    verifEnrollment('Unassigned', 'Student', GradeLevel::Grade3, [
        'school_year' => '2025-2026',
    ]);

    TeacherAssignment::factory()->create([
        'teacher_id' => $teacher->id,
        'section_id' => $section->id,
        'school_year' => $section->school_year,
    ]);

    $response = $this->actingAs($this->teacher)
        ->get(route('verification.index'));

    expect(collect($response->viewData('enrollments'))->pluck('id')->all())->toBe([$assigned->id])
        ->and(collect($response->viewData('schoolYears'))->all())->toBe([$assigned->school_year])
        ->and($response->viewData('total'))->toBe(1);
});

/*
|--------------------------------------------------------------------------
| What the list shows
|--------------------------------------------------------------------------
*/

test('each row shows the student, the enrollment and the status', function () {
    $section = Section::factory()->forGrade(GradeLevel::Grade3)->create(['name' => '3-Peace']);
    $enrollment = verifEnrollment('Ana', 'Cruz', GradeLevel::Grade3, [
        'lrn' => '123456789012',
        'section_id' => $section->id,
        'verification' => VerificationStatus::Verified,
    ], [
        'sex' => Sex::Female,
        'birth_date' => '2015-03-01',
    ]);

    $response = $this->actingAs($this->admin)
        ->get(route('verification.index'))
        ->assertOk()
        ->assertViewIs('verification.index');

    $row = $response->viewData('enrollments')[0];

    expect(count($response->viewData('enrollments')))->toBe(1)
        ->and($row['id'])->toBe($enrollment->id)
        ->and($row['name'])->toBe('Ana Cruz')
        ->and($row['lrn'])->toBe('123456789012')
        ->and($row['sex'])->toBe('Female')
        ->and($row['birth_date'])->toBe('2015-03-01')
        ->and($row['grade_label'])->toBe(GradeLevel::Grade3->label())
        ->and($row['school_year'])->toBe($enrollment->school_year)
        ->and($row['section'])->toBe('3-Peace')
        ->and($row['status']['value'])->toBe('VERIFIED')
        ->and($row['status']['label'])->toBe('Verified');
});

test('students are sorted by last name then first name by default', function () {
    $zed = verifEnrollment('Zed', 'Abad');
    $amy = verifEnrollment('Amy', 'Abad');
    $ben = verifEnrollment('Ben', 'Zamora');

    expect(verifRowIds($this->actingAs($this->admin)->get(route('verification.index'))))
        ->toBe([$amy->id, $zed->id, $ben->id]);
});

test('the status tabs show a count for every status and a total', function () {
    verifEnrollment('A', 'One', GradeLevel::Grade3);
    verifEnrollment('B', 'Two', GradeLevel::Grade3);
    verifEnrollment('C', 'Three', GradeLevel::Grade3, ['verification' => VerificationStatus::Verified]);
    verifEnrollment('D', 'Four', GradeLevel::Grade1, ['verification' => VerificationStatus::Verified]);
    verifEnrollment('E', 'Five', GradeLevel::Grade1, ['verification' => VerificationStatus::Dropped]);

    $response = $this->actingAs($this->admin)
        ->get(route('verification.index'));

    $statuses = $response->viewData('statuses');

    expect($response->viewData('total'))->toBe(5)
        ->and(count($statuses))->toBe(7)
        ->and(collect($statuses)->pluck('count', 'value')->all())->toBe([
            'PROCESSING' => 2,
            'VERIFIED' => 2,
            'REJECTED' => 0,
            'WITHDRAWN' => 0,
            'TRANSFERRED_IN' => 0,
            'TRANSFERRED_OUT' => 0,
            'DROPPED' => 1,
        ]);
});

test('choosing a status tab shows only those students', function () {
    verifEnrollment('A', 'One');
    $verified = verifEnrollment('B', 'Two', GradeLevel::Grade3, ['verification' => VerificationStatus::Verified]);

    $response = $this->actingAs($this->admin)->get(route('verification.index', ['status' => 'VERIFIED']));

    expect(verifRowIds($response))->toBe([$verified->id]);

    expect($response->viewData('filters')['status'])->toBe('VERIFIED');
});

test('the tab counts follow the other filters but not the chosen tab', function () {
    verifEnrollment('A', 'One', GradeLevel::Grade3);
    verifEnrollment('B', 'Two', GradeLevel::Grade3, ['verification' => VerificationStatus::Verified]);
    verifEnrollment('C', 'Three', GradeLevel::Grade1, ['verification' => VerificationStatus::Verified]);

    $response = $this->actingAs($this->admin)
        ->get(route('verification.index', ['grade' => '3', 'status' => 'VERIFIED']));

    $counts = collect($response->viewData('statuses'))->pluck('count', 'value');

    expect(count($response->viewData('enrollments')))->toBe(1)
        ->and($response->viewData('total'))->toBe(2)
        ->and($counts->only(['PROCESSING', 'VERIFIED'])->all())->toBe([
            'PROCESSING' => 1,
            'VERIFIED' => 1,
        ]);
});

/*
|--------------------------------------------------------------------------
| Filters and search
|--------------------------------------------------------------------------
*/

test('the list can be filtered by grade, school year and sex', function () {
    $kinder = verifEnrollment('A', 'One', GradeLevel::Kindergarten, [], ['sex' => Sex::Male]);
    $grade3 = verifEnrollment('B', 'Two', GradeLevel::Grade3, [], ['sex' => Sex::Female]);
    $oldYear = verifEnrollment('C', 'Three', GradeLevel::Grade3, ['school_year' => '2020-2021'], ['sex' => Sex::Female]);

    $this->actingAs($this->admin);

    expect(verifRowIds($this->get(route('verification.index', ['grade' => 'K']))))->toBe([$kinder->id])
        ->and(verifRowIds($this->get(route('verification.index', ['school_year' => '2020-2021']))))->toBe([$oldYear->id])
        ->and(verifRowIds($this->get(route('verification.index', ['sex' => 'FEMALE']))))->toBe([$oldYear->id, $grade3->id])
        ->and(verifRowIds($this->get(route('verification.index', ['grade' => '3', 'sex' => 'FEMALE', 'school_year' => $grade3->school_year]))))->toBe([$grade3->id]);
});

test('the school years offered are the ones in the data, newest first', function () {
    verifEnrollment('A', 'One', GradeLevel::Grade3, ['school_year' => '2020-2021']);
    verifEnrollment('B', 'Two', GradeLevel::Grade3, ['school_year' => '2026-2027']);
    verifEnrollment('C', 'Three', GradeLevel::Grade3, ['school_year' => '2026-2027']);

    $response = $this->actingAs($this->admin)->get(route('verification.index'));

    expect(collect($response->viewData('schoolYears'))->all())->toBe(['2026-2027', '2020-2021']);
});

test('search finds students by any part of the name, in any order, or by LRN', function () {
    $ana = verifEnrollment('Ana', 'Cruz', GradeLevel::Grade3, ['lrn' => '111111111111']);
    $ben = verifEnrollment('Ben', 'Cruzado', GradeLevel::Grade3, ['lrn' => '333333333333']);
    $cara = verifEnrollment('Cara', 'Dizon', GradeLevel::Grade3, ['lrn' => '222222222222']);

    $this->actingAs($this->admin);

    expect(verifRowIds($this->get(route('verification.index', ['q' => 'cruz']))))->toBe([$ana->id, $ben->id])
        ->and(verifRowIds($this->get(route('verification.index', ['q' => 'ana cruz']))))->toBe([$ana->id])
        ->and(verifRowIds($this->get(route('verification.index', ['q' => 'cruz ana']))))->toBe([$ana->id])
        ->and(verifRowIds($this->get(route('verification.index', ['q' => '2222']))))->toBe([$cara->id])
        ->and(verifRowIds($this->get(route('verification.index', ['q' => 'nobody']))))->toBe([]);
});

test('search wildcard characters are ignored rather than matching everything oddly', function () {
    verifEnrollment('Ana', 'Cruz');
    verifEnrollment('Ben', 'Dizon');

    $response = $this->actingAs($this->admin)
        ->get(route('verification.index', ['q' => '%_']))
        ->assertOk();

    expect(count($response->viewData('enrollments')))->toBe(2);
});

test('unknown filter and sort values are ignored instead of breaking the page', function () {
    verifEnrollment('Ana', 'Cruz');

    $response = $this->actingAs($this->admin)
        ->get(route('verification.index', [
            'status' => 'nope',
            'grade' => 'x',
            'sex' => 'z',
            'sort' => 'name; drop table students',
            'dir' => 'sideways',
        ]))
        ->assertOk();

    $filters = $response->viewData('filters');

    expect(count($response->viewData('enrollments')))->toBe(1)
        ->and($filters['status'])->toBeNull()
        ->and($filters['grade'])->toBeNull()
        ->and($filters['sex'])->toBeNull()
        ->and($filters['sort'])->toBe('name')
        ->and($filters['dir'])->toBe('asc');
});

/*
|--------------------------------------------------------------------------
| Sorting
|--------------------------------------------------------------------------
*/

test('the list sorts by every column in both directions', function (string $column, string $direction, array $expected) {
    $a = verifEnrollment('Zed', 'Abad', GradeLevel::Kindergarten, [
        'lrn' => '100000000001', 'school_year' => '2024-2025', 'verification' => VerificationStatus::Verified,
    ], ['sex' => Sex::Female, 'birth_date' => '2015-03-01']);
    $b = verifEnrollment('Amy', 'Bautista', GradeLevel::Grade1, [
        'lrn' => '300000000003', 'school_year' => '2026-2027', 'verification' => VerificationStatus::Rejected,
    ], ['sex' => Sex::Male, 'birth_date' => '2013-01-01']);
    $c = verifEnrollment('Ben', 'Cruz', GradeLevel::Grade6, [
        'lrn' => '200000000002', 'school_year' => '2025-2026', 'verification' => VerificationStatus::Processing,
    ], ['sex' => Sex::Female, 'birth_date' => '2014-06-15']);

    $byKey = ['a' => $a->id, 'b' => $b->id, 'c' => $c->id];

    $response = $this->actingAs($this->admin)
        ->get(route('verification.index', ['sort' => $column, 'dir' => $direction]));

    expect(verifRowIds($response))->toBe(array_map(fn (string $key): int => $byKey[$key], $expected));
})->with([
    'name asc' => ['name', 'asc', ['a', 'b', 'c']],
    'name desc' => ['name', 'desc', ['c', 'b', 'a']],
    'lrn asc' => ['lrn', 'asc', ['a', 'c', 'b']],
    'lrn desc' => ['lrn', 'desc', ['b', 'c', 'a']],
    'sex asc' => ['sex', 'asc', ['a', 'c', 'b']],
    'sex desc' => ['sex', 'desc', ['b', 'a', 'c']],
    'birth date asc' => ['birth_date', 'asc', ['b', 'c', 'a']],
    'birth date desc' => ['birth_date', 'desc', ['a', 'c', 'b']],
    'grade asc' => ['grade', 'asc', ['a', 'b', 'c']],
    'grade desc' => ['grade', 'desc', ['c', 'b', 'a']],
    'school year asc' => ['school_year', 'asc', ['a', 'c', 'b']],
    'school year desc' => ['school_year', 'desc', ['b', 'c', 'a']],
    'status asc' => ['status', 'asc', ['c', 'b', 'a']],
    'status desc' => ['status', 'desc', ['a', 'b', 'c']],
]);

test('every grade level sorts in school order, with kindergarten first', function () {
    // Created out of order on purpose.
    $ids = [];

    foreach ([6, 2, 0, 5, 1, 4, 3] as $position => $index) {
        $grade = GradeLevel::cases()[$index];
        $ids[$grade->value] = verifEnrollment("Student{$position}", "Last{$position}", $grade)->id;
    }

    $expected = collect(GradeLevel::cases())
        ->sortBy(fn (GradeLevel $grade): int => $grade->sortOrder())
        ->map(fn (GradeLevel $grade): int => $ids[$grade->value])
        ->values()
        ->all();

    $this->actingAs($this->admin);

    expect(verifRowIds($this->get(route('verification.index', ['sort' => 'grade']))))->toBe($expected)
        ->and(verifRowIds($this->get(route('verification.index', ['sort' => 'grade', 'dir' => 'desc']))))->toBe(array_reverse($expected));
});

test('the grade order used in the query matches the grade levels', function () {
    foreach (GradeLevel::cases() as $grade) {
        expect(VerificationController::GRADE_ORDER_SQL)
            ->toContain("WHEN '{$grade->value}' THEN {$grade->sortOrder()}");
    }

    // One WHEN for each grade level, and nothing extra.
    expect(substr_count(VerificationController::GRADE_ORDER_SQL, 'WHEN'))->toBe(count(GradeLevel::cases()));
});

/*
|--------------------------------------------------------------------------
| Paging
|--------------------------------------------------------------------------
*/

test('the list is paged', function () {
    Enrollment::factory()->count(30)->create();

    $this->actingAs($this->admin);

    $first = $this->get(route('verification.index'));
    $firstPage = $first->viewData('pagination');

    expect(count($first->viewData('enrollments')))->toBe(25)
        ->and($firstPage['page'])->toBe(1)
        ->and($firstPage['last_page'])->toBe(2)
        ->and($firstPage['total'])->toBe(30)
        ->and($firstPage['from'])->toBe(1)
        ->and($firstPage['to'])->toBe(25);

    $second = $this->get(route('verification.index', ['page' => 2]));
    $secondPage = $second->viewData('pagination');

    expect(count($second->viewData('enrollments')))->toBe(5)
        ->and($secondPage['page'])->toBe(2)
        ->and($secondPage['from'])->toBe(26)
        ->and($secondPage['to'])->toBe(30);
});
