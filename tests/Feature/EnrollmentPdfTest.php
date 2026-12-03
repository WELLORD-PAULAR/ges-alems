<?php

use App\Models\AuditLog;
use App\Models\Enrollment;
use App\Models\Section;
use App\Models\Teacher;
use App\Models\TeacherAssignment;
use App\Models\User;

test('guest cannot download an enrollment pdf', function () {
    $enrollment = Enrollment::factory()->create();

    $this->get(route('enrollments.pdf', $enrollment))
        ->assertRedirect(route('login'));
});

test('teacher can download an enrollment pdf', function () {
    $teacher = User::factory()->teacher()->create();
    $enrollment = Enrollment::factory()->create();
    $teacherProfile = Teacher::factory()->create(['user_id' => $teacher->id]);
    $section = Section::factory()
        ->forGrade($enrollment->grade_level)
        ->forSchoolYear($enrollment->school_year)
        ->create();
    $enrollment->update(['section_id' => $section->id]);
    TeacherAssignment::factory()->create([
        'teacher_id' => $teacherProfile->id,
        'section_id' => $section->id,
        'school_year' => $enrollment->school_year,
    ]);

    $response = $this->actingAs($teacher)
        ->get(route('enrollments.pdf', $enrollment));

    $response->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');

    expect($response->headers->get('Content-Disposition'))
        ->toContain('attachment; filename="enrollment_')
        ->and($response->getContent())->toStartWith('%PDF-');

    expect(AuditLog::query()->sole()->event)
        ->toBe(AuditLog::EVENT_MEDICAL_DATA_VIEWED);
});

test('teacher cannot download a pdf for an enrollment outside assigned sections', function () {
    $teacher = User::factory()->teacher()->create();
    $enrollment = Enrollment::factory()->create();

    $this->actingAs($teacher)
        ->get(route('enrollments.pdf', $enrollment))
        ->assertForbidden();

    expect(AuditLog::query()->count())->toBe(0);
});

test('admin can download an enrollment pdf without optional detail records', function () {
    $admin = User::factory()->admin()->create();
    $enrollment = Enrollment::factory()->create([
        'lrn' => null,
        'learning_modality' => null,
    ]);

    $response = $this->actingAs($admin)
        ->get(route('enrollments.pdf', $enrollment));

    $response->assertOk();
    expect($response->getContent())->toStartWith('%PDF-');
});
