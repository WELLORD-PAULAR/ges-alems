<?php

namespace App\Http\Controllers;

use App\Enums\GradeLevel;
use App\Models\TeacherAssignment;
use App\Support\SchoolYear;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function admin(): View
    {
        $schoolYear = SchoolYear::current();

        $enrollments = DB::table('enrollments')
            ->where('school_year', $schoolYear);

        $total = (clone $enrollments)->count();

        $pending = (clone $enrollments)
            ->where(function ($query) {
                $query->whereNull('verification')
                    ->orWhereRaw("TRIM(COALESCE(verification, '')) = ''")
                    ->orWhereIn('verification', ['PROCESSING', 'PENDING']);
            })
            ->count();

        $verified = (clone $enrollments)
            ->where('verification', 'VERIFIED')
            ->count();

        $rejected = (clone $enrollments)
            ->where('verification', 'REJECTED')
            ->count();

        return view('admin.dashboard', [
            'schoolYear' => $schoolYear,
            'counts' => [
                'total' => $total,
                'pending' => $pending,
                'verified' => $verified,
                'rejected' => $rejected,
            ],
        ]);
    }

    public function teacher(Request $request): Response
    {
        $schoolYear = SchoolYear::current();
        $teacher = $request->user()->teacher;

        $sectionIds = $teacher
            ? TeacherAssignment::query()
                ->forTeacher($teacher)
                ->forSchoolYear($schoolYear)
                ->select('section_id')
                ->distinct()
                ->pluck('section_id')
            : collect();

        $students = DB::table('enrollments')
            ->join('students', 'students.id', '=', 'enrollments.student_id')
            ->leftJoin('sections', 'sections.id', '=', 'enrollments.section_id')
            ->where('enrollments.school_year', $schoolYear)
            ->whereIn('enrollments.section_id', $sectionIds)
            ->select([
                'enrollments.id',
                'enrollments.grade_level',
                'enrollments.verification',
                'sections.name as section_name',
                'students.first_name',
                'students.middle_name',
                'students.last_name',
                'students.extension',
            ])
            ->get()
            ->map(function (object $student): array {
                /** @var object{id: int|string, grade_level: string|null, verification: string|null, section_name: string|null, first_name: string|null, middle_name: string|null, last_name: string|null, extension: string|null} $student */
                return $this->formatStudent($student);
            });

        // Keep only the three dashboard groups.
        $students = $students->filter(
            fn (array $student): bool => in_array(
                $student['status'],
                ['VERIFIED', 'PENDING', 'REJECTED'],
                true,
            ),
        );

        // Apply filters after normalization so legacy grade/status values work.
        $gradeFilter = $request->query('grade', 'all');
        $statusFilter = $request->query('status', 'all');

        if ($gradeFilter !== 'all') {
            $students = $students->where('grade', $gradeFilter);
        }

        if ($statusFilter !== 'all') {
            $students = $students->where('status', strtoupper($statusFilter));
        }

        $students = $students->sort(function (array $a, array $b): int {
            $gradeComparison = $a['grade_sort'] <=> $b['grade_sort'];

            if ($gradeComparison !== 0) {
                return $gradeComparison;
            }

            return strcasecmp($a['student_name'], $b['student_name']);
        })->values();

        $groups = [
            'verified' => $students->where('status', 'VERIFIED')->values(),
            'pending' => $students->where('status', 'PENDING')->values(),
            'rejected' => $students->where('status', 'REJECTED')->values(),
        ];

        return Inertia::render('teacher/Dashboard', [
            'schoolYear' => $schoolYear,
            'filters' => [
                'grade' => $gradeFilter,
                'status' => $statusFilter,
            ],
            'grades' => GradeLevel::options(),
            'groups' => $groups,
            'counts' => [
                'verified' => $groups['verified']->count(),
                'pending' => $groups['pending']->count(),
                'rejected' => $groups['rejected']->count(),
            ],
        ]);
    }

    /**
     * Normalize legacy database values before passing them to Vue.
     *
     * @param object{
     *     id: int|string,
     *     grade_level: string|null,
     *     verification: string|null,
     *     section_name: string|null,
     *     first_name: string|null,
     *     middle_name: string|null,
     *     last_name: string|null,
     *     extension: string|null
     * } $student
     * @return array{
     *     id: int,
     *     grade: string|null,
     *     grade_label: string,
     *     grade_sort: int,
     *     section_name: string|null,
     *     student_name: string,
     *     status: string
     * }
     */
    private function formatStudent(object $student): array
    {
        $grade = GradeLevel::fromLegacy($student->grade_level);
        $rawStatus = strtoupper(trim((string) $student->verification));

        $status = match ($rawStatus) {
            'VERIFIED' => 'VERIFIED',
            'REJECTED' => 'REJECTED',
            'PROCESSING', 'PENDING', '' => 'PENDING',
            default => $rawStatus,
        };

        $studentName = trim(implode(' ', array_filter([
            $student->first_name,
            $student->middle_name,
            $student->last_name,
            $student->extension,
        ])));

        return [
            'id' => (int) $student->id,
            'grade' => $grade?->value,
            'grade_label' => $grade?->label() ?? 'Unknown grade',
            'grade_sort' => $grade?->sortOrder() ?? 99,
            'section_name' => $student->section_name,
            'student_name' => $studentName,
            'status' => $status,
        ];
    }
}
