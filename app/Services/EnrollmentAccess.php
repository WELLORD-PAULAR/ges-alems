<?php

namespace App\Services;

use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder as QueryBuilder;

class EnrollmentAccess
{
    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public function constrain(Builder $query, User $user): Builder
    {
        if ($user->isAdmin()) {
            return $query;
        }

        $teacher = $user->teacher;

        if (! $user->isTeacher() || $teacher === null) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereExists(function (QueryBuilder $assignments) use ($teacher): void {
            $assignments->selectRaw('1')
                ->from('teacher_assignments')
                ->join('sections as assigned_sections', 'assigned_sections.id', '=', 'teacher_assignments.section_id')
                ->whereColumn('teacher_assignments.section_id', 'enrollments.section_id')
                ->whereColumn('teacher_assignments.school_year', 'enrollments.school_year')
                ->whereColumn('assigned_sections.school_year', 'enrollments.school_year')
                ->where('teacher_assignments.teacher_id', $teacher->id);
        });
    }

    public function canView(User $user, Enrollment $enrollment): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        $teacher = $user->teacher;

        if (! $user->isTeacher() || $teacher === null || $enrollment->section_id === null) {
            return false;
        }

        return $this->constrain(
            Enrollment::query()->whereKey($enrollment->getKey()),
            $user,
        )->exists();
    }
}
