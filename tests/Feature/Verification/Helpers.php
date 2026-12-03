<?php

/*
| Helpers shared by the verification tests. This file is not a test (its name
| does not end in "Test"), so Pest does not run it. The test files require it.
*/

use App\Enums\GradeLevel;
use App\Enums\VerificationStatus;
use App\Models\Enrollment;
use App\Models\Section;
use App\Models\Teacher;
use App\Models\TeacherAssignment;
use App\Models\User;

/**
 * A complete, valid form for an enrollment as it stands. Override any group's
 * fields, or add the other groups and a status.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function verifPayload(Enrollment $enrollment, array $overrides = []): array
{
    $enrollment->loadMissing('student');
    $student = $enrollment->student;

    $payload = [
        'student' => [
            'last_name' => $student->last_name,
            'first_name' => $student->first_name,
            'middle_name' => $student->middle_name,
            'extension' => $student->extension,
            'birth_date' => $student->birth_date?->format('Y-m-d'),
            'sex' => $student->sex?->value,
            'place_of_birth' => $student->place_of_birth,
            'psa_bcn' => $student->psa_bcn,
        ],
        'enrollment' => [
            'grade_level' => $enrollment->grade_level->value,
            'school_year' => $enrollment->school_year,
            'lrn' => $enrollment->lrn,
            'learning_classification' => $enrollment->learning_classification,
            'learning_modality' => $enrollment->learning_modality ?? [],
        ],
    ];

    foreach (['student', 'enrollment'] as $group) {
        $payload[$group] = array_merge($payload[$group], $overrides[$group] ?? []);
        unset($overrides[$group]);
    }

    return array_merge($payload, $overrides);
}

/** An enrollment placed in a section that fits it. */
function verifPlaced(VerificationStatus $status, GradeLevel $grade = GradeLevel::Grade3): Enrollment
{
    $section = Section::factory()->forGrade($grade)->create(['name' => '3-Peace']);

    return Enrollment::factory()->create([
        'grade_level' => $grade,
        'section_id' => $section->id,
        'verification' => $status,
    ]);
}

function assignTeacherToEnrollment(User $user, Enrollment $enrollment): void
{
    $section = $enrollment->section_id === null
        ? Section::factory()
            ->forGrade($enrollment->grade_level)
            ->forSchoolYear($enrollment->school_year)
            ->create()
        : $enrollment->section()->firstOrFail();

    if ($enrollment->section_id === null) {
        $enrollment->update(['section_id' => $section->id]);
    }

    $teacher = Teacher::factory()->create(['user_id' => $user->id]);

    TeacherAssignment::factory()->create([
        'teacher_id' => $teacher->id,
        'section_id' => $section->id,
        'school_year' => $enrollment->school_year,
    ]);
}
