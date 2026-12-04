<?php

use App\Enums\GradeLevel;
use App\Enums\Role;
use App\Models\Enrollment;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeacherAssignment;
use App\Models\User;
use App\Support\SchoolYear;
use Illuminate\Support\Facades\DB;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));

    $response->assertRedirect(route('login'));
});

test('admin users are redirected to the admin dashboard', function () {
    $user = User::factory()->create([
        'role' => Role::Admin,
    ]);

    $this->actingAs($user);

    $response = $this->get(route('dashboard'));

    $response->assertRedirect(route('admin.dashboard'));
});

test('teacher users are redirected to the teacher dashboard', function () {
    $user = User::factory()->create([
        'role' => Role::Teacher,
    ]);

    $this->actingAs($user);

    $response = $this->get(route('dashboard'));

    $response->assertRedirect(route('teacher.dashboard'));
});

test('admin dashboard counts current school year enrollments by status', function () {
    $schoolYear = SchoolYear::current();

    $statuses = [
        'PROCESSING',
        'PENDING',
        '',
        'VERIFIED',
        'REJECTED',
        'WITHDRAWN',
        'TRANSFERRED_IN',
        'TRANSFERRED_OUT',
        'DROPPED',
    ];

    foreach ($statuses as $status) {
        $enrollment = Enrollment::factory()->create([
            'school_year' => $schoolYear,
        ]);

        DB::table('enrollments')
            ->where('id', $enrollment->id)
            ->update(['verification' => $status]);
    }

    Enrollment::factory()->create([
        'school_year' => '2025-2026',
        'verification' => 'VERIFIED',
    ]);

    $admin = User::factory()->admin()->create();

    $response = $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertViewIs('admin.dashboard');

    $counts = $response->viewData('counts');

    expect($response->viewData('schoolYear'))->toBe($schoolYear)
        ->and($counts['total'])->toBe(9)
        ->and($counts['pending'])->toBe(3)
        ->and($counts['verified'])->toBe(1)
        ->and($counts['rejected'])->toBe(1);
});

test('teacher dashboard only shows students from assigned current year sections grouped and sorted by grade', function () {
    $schoolYear = SchoolYear::current();

    $user = User::factory()->teacher()->create();

    $teacher = Teacher::factory()->create([
        'user_id' => $user->id,
    ]);

    $kindergarten = Section::factory()
        ->forGrade(GradeLevel::Kindergarten)
        ->create(['school_year' => $schoolYear]);

    $gradeOne = Section::factory()
        ->forGrade(GradeLevel::Grade1)
        ->create(['school_year' => $schoolYear]);

    $gradeTwo = Section::factory()
        ->forGrade(GradeLevel::Grade2)
        ->create(['school_year' => $schoolYear]);

    $gradeSix = Section::factory()
        ->forGrade(GradeLevel::Grade6)
        ->create(['school_year' => $schoolYear]);

    $unassignedSection = Section::factory()->create([
        'school_year' => $schoolYear,
    ]);

    $oldYearSection = Section::factory()->create([
        'school_year' => '2025-2026',
    ]);

    $subject = Subject::factory()->create();

    foreach ([$kindergarten, $gradeOne, $gradeTwo, $gradeSix] as $section) {
        TeacherAssignment::factory()->create([
            'teacher_id' => $teacher->id,
            'subject_id' => $subject->id,
            'section_id' => $section->id,
            'school_year' => $schoolYear,
        ]);
    }

    TeacherAssignment::factory()->create([
        'teacher_id' => $teacher->id,
        'section_id' => $oldYearSection->id,
        'school_year' => '2025-2026',
    ]);

    $createEnrollment = function (
        Section $section,
        string $firstName,
        string $lastName,
        string $grade,
        string $status,
    ): void {
        $student = Student::factory()->create([
            'first_name' => $firstName,
            'middle_name' => null,
            'last_name' => $lastName,
            'extension' => null,
        ]);

        $enrollment = Enrollment::factory()->create([
            'student_id' => $student->id,
            'section_id' => $section->id,
            'school_year' => SchoolYear::current(),
            'grade_level' => $grade,
        ]);

        DB::table('enrollments')
            ->where('id', $enrollment->id)
            ->update(['verification' => $status]);
    };

    $createEnrollment($kindergarten, 'Kara', 'Student', 'K', 'VERIFIED');
    $createEnrollment($gradeOne, 'Zane', 'Student', '1', 'VERIFIED');
    $createEnrollment($gradeOne, 'Amy', 'Student', '1', 'VERIFIED');
    $createEnrollment($gradeTwo, 'Ben', 'Student', '2', 'PROCESSING');
    $createEnrollment($gradeSix, 'Drew', 'Student', '6', 'REJECTED');

    $createEnrollment($unassignedSection, 'Outside', 'Student', '3', 'VERIFIED');
    $createEnrollment($oldYearSection, 'Previous', 'Student', '4', 'PENDING');

    $response = $this->actingAs($user)
        ->get(route('teacher.dashboard'))
        ->assertOk()
        ->assertViewIs('teacher.dashboard');

    $groups = $response->viewData('groups');
    $counts = $response->viewData('counts');

    expect($response->viewData('schoolYear'))->toBe($schoolYear)
        ->and(count($groups['verified']))->toBe(3)
        ->and(count($groups['pending']))->toBe(1)
        ->and(count($groups['rejected']))->toBe(1)
        ->and($groups['verified'][0]['student_name'])->toBe('Kara Student')
        ->and($groups['verified'][1]['student_name'])->toBe('Amy Student')
        ->and($groups['verified'][2]['student_name'])->toBe('Zane Student')
        ->and($groups['pending'][0]['student_name'])->toBe('Ben Student')
        ->and($groups['rejected'][0]['student_name'])->toBe('Drew Student')
        ->and($counts['verified'])->toBe(3)
        ->and($counts['pending'])->toBe(1)
        ->and($counts['rejected'])->toBe(1);
});

test('teacher dashboard filters assigned students by grade and status', function () {
    $schoolYear = SchoolYear::current();

    $user = User::factory()->teacher()->create();

    $teacher = Teacher::factory()->create([
        'user_id' => $user->id,
    ]);

    $section = Section::factory()
        ->forGrade(GradeLevel::Grade1)
        ->create(['school_year' => $schoolYear]);

    TeacherAssignment::factory()->create([
        'teacher_id' => $teacher->id,
        'section_id' => $section->id,
        'school_year' => $schoolYear,
    ]);

    $createEnrollment = function (
        string $firstName,
        string $grade,
        string $status,
    ) use ($section, $schoolYear): void {
        $student = Student::factory()->create([
            'first_name' => $firstName,
            'middle_name' => null,
            'last_name' => 'Student',
            'extension' => null,
        ]);

        $enrollment = Enrollment::factory()->create([
            'student_id' => $student->id,
            'section_id' => $section->id,
            'school_year' => $schoolYear,
            'grade_level' => $grade,
        ]);

        DB::table('enrollments')
            ->where('id', $enrollment->id)
            ->update(['verification' => $status]);
    };

    $createEnrollment('PendingOne', '1', 'PROCESSING');
    $createEnrollment('VerifiedOne', '1', 'VERIFIED');
    $createEnrollment('PendingTwo', '2', 'PENDING');

    $response = $this->actingAs($user)
        ->get(route('teacher.dashboard', [
            'grade' => '1',
            'status' => 'pending',
        ]))
        ->assertOk();

    $groups = $response->viewData('groups');
    $filters = $response->viewData('filters');

    expect($filters['grade'])->toBe('1')
        ->and($filters['status'])->toBe('pending')
        ->and(count($groups['verified']))->toBe(0)
        ->and(count($groups['pending']))->toBe(1)
        ->and(count($groups['rejected']))->toBe(0)
        ->and($groups['pending'][0]['student_name'])->toBe('PendingOne Student');
});
