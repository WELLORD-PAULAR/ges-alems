<?php

namespace App\Http\Controllers;

use App\Enums\GradeLevel;
use App\Enums\Sex;
use App\Enums\VerificationStatus;
use App\Http\Requests\Verification\UpdateEnrollmentRequest;
use App\Models\AuditLog;
use App\Models\Enrollment;
use App\Models\IndigenousGroup;
use App\Models\MotherTongue;
use App\Models\Religion;
use App\Models\User;
use App\Services\EnrollmentAccess;
use App\Services\EnrollmentMedicalDataAudit;
use App\Services\EnrollmentUpdater;
use App\Support\EnrollmentOptions;
use BackedEnum;
use Carbon\CarbonInterface;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The enrollment verification screens for teachers and admins: a filtered list
 * and a form that edits every part of one enrollment.
 */
class VerificationController extends Controller
{
    private const PER_PAGE = 25;

    private const SORTS = ['name', 'lrn', 'sex', 'birth_date', 'grade', 'school_year', 'status'];

    /**
     * Grade levels in school order, Kindergarten first. It is a fixed string
     * (not built from the enum) so the database never sees input, and so it
     * works the same on every database. A test keeps it in step with
     * {@see GradeLevel::sortOrder()}.
     */
    public const GRADE_ORDER_SQL = "CASE enrollments.grade_level WHEN 'K' THEN 0 WHEN '1' THEN 1 WHEN '2' THEN 2 WHEN '3' THEN 3 WHEN '4' THEN 4 WHEN '5' THEN 5 WHEN '6' THEN 6 ELSE 99 END";

    /**
     * The list, filtered by status tab, grade, school year, sex and search, and
     * sorted by any column. The tab counts follow the other filters, so they
     * always add up to what the filters would show with no tab chosen.
     */
    public function index(Request $request, EnrollmentAccess $enrollmentAccess): View
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $status = VerificationStatus::tryFrom($this->text($request->query('status')) ?? '');
        $grade = GradeLevel::tryFrom($this->text($request->query('grade')) ?? '');
        $sex = Sex::tryFrom($this->text($request->query('sex')) ?? '');
        $schoolYear = $this->text($request->query('school_year'));
        $search = $this->text($request->query('q')) ?? '';

        $sortParam = $this->text($request->query('sort'));
        $sort = in_array($sortParam, self::SORTS, true) ? $sortParam : 'name';
        $direction = $this->text($request->query('dir')) === 'desc' ? 'desc' : 'asc';

        // Every word must match the name or the LRN, in any order.
        $terms = array_slice(array_values(array_filter(
            preg_split('/\s+/', str_replace(['%', '_', '\\'], '', trim($search))) ?: [],
            fn (string $term): bool => $term !== '',
        )), 0, 5);

        $filtered = function () use ($grade, $schoolYear, $sex, $terms, $user, $enrollmentAccess): Builder {
            $query = Enrollment::query()
                ->join('students', 'students.id', '=', 'enrollments.student_id')
                ->when($grade, fn (Builder $query, GradeLevel $grade) => $query->where('enrollments.grade_level', $grade->value))
                ->when($schoolYear, fn (Builder $query, string $year) => $query->where('enrollments.school_year', $year))
                ->when($sex, fn (Builder $query, Sex $sex) => $query->where('students.sex', $sex->value))
                ->where(function (Builder $query) use ($terms): void {
                    foreach ($terms as $term) {
                        $like = '%'.$term.'%';

                        $query->where(function (Builder $inner) use ($like): void {
                            $inner->where('students.first_name', 'like', $like)
                                ->orWhere('students.middle_name', 'like', $like)
                                ->orWhere('students.last_name', 'like', $like)
                                ->orWhere('enrollments.lrn', 'like', $like);
                        });
                    }
                });

            return $enrollmentAccess->constrain($query, $user);
        };

        $counts = $filtered()
            ->selectRaw('enrollments.verification as status, count(*) as total')
            ->groupBy('enrollments.verification')
            ->pluck('total', 'status');

        $query = $filtered()
            ->when($status, fn (Builder $query, VerificationStatus $status) => $query->where('enrollments.verification', $status->value))
            ->select('enrollments.*')
            ->with(['student', 'section']);

        match ($sort) {
            'lrn' => $query->orderBy('enrollments.lrn', $direction),
            'sex' => $query->orderBy('students.sex', $direction),
            'birth_date' => $query->orderBy('students.birth_date', $direction),
            'grade' => $query->orderBy(DB::raw(self::GRADE_ORDER_SQL), $direction),
            'school_year' => $query->orderBy('enrollments.school_year', $direction),
            'status' => $query->orderBy('enrollments.verification', $direction),
            default => $query
                ->orderBy('students.last_name', $direction)
                ->orderBy('students.first_name', $direction)
                ->orderBy('students.middle_name', $direction),
        };

        $paginator = $query->orderBy('enrollments.id')->paginate(self::PER_PAGE)->withQueryString();

        $rows = collect($paginator->items())
            ->map(fn (Enrollment $enrollment): array => [
                'id' => $enrollment->id,
                'name' => $enrollment->student->fullName(),
                'lrn' => $enrollment->lrn,
                'sex' => $enrollment->student->sex?->label(),
                'birth_date' => $enrollment->student->birth_date?->format('Y-m-d'),
                'grade_label' => $enrollment->grade_level->label(),
                'school_year' => $enrollment->school_year,
                'section' => $enrollment->section?->name,
                'status' => $this->statusPayload($enrollment->verification),
            ])
            ->values();

        $statuses = array_map(
            fn (VerificationStatus $case): array => $this->statusPayload($case) + [
                'count' => (int) ($counts[$case->value] ?? 0),
            ],
            VerificationStatus::cases(),
        );

        return view('verification.index', [
            'enrollments' => $rows,
            'pagination' => [
                'page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'total' => $paginator->total(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
            ],
            'filters' => [
                'status' => $status?->value,
                'grade' => $grade?->value,
                'school_year' => $schoolYear,
                'sex' => $sex?->value,
                'q' => $search,
                'sort' => $sort,
                'dir' => $direction,
            ],
            'statuses' => $statuses,
            'total' => array_sum(array_column($statuses, 'count')),
            'grades' => GradeLevel::options(),
            'sexes' => Sex::options(),
            'schoolYears' => $enrollmentAccess
                ->constrain(Enrollment::query(), $user)
                ->distinct()
                ->orderByDesc('school_year')
                ->pluck('school_year'),
        ]);
    }

    public function edit(
        Request $request,
        Enrollment $enrollment,
        EnrollmentMedicalDataAudit $medicalDataAudit,
        EnrollmentAccess $enrollmentAccess,
    ): Response {
        $user = $request->user();
        abort_unless($user instanceof User, 403);
        abort_unless($enrollmentAccess->canView($user, $enrollment), 403);

        $enrollment->load(['student', 'section', 'address', 'parents', 'medical', 'specialNeeds']);

        $isAdmin = $user->isAdmin();
        $current = $enrollment->verification;

        $history = AuditLog::query()
            ->with('user:id,name')
            ->where('enrollment_id', $enrollment->id)
            ->latest('created_at')
            ->latest('id')
            ->limit(10)
            ->get()
            ->map(function (AuditLog $log): array {
                // The account may have been deleted since, which leaves no user.
                $user = $log->user_id === null ? null : $log->user;

                return [
                    'id' => $log->id,
                    'summary' => $this->summary($log),
                    'who' => $user->name ?? (string) data_get($log->meta, 'actor.name', 'Unknown'),
                    'when' => $log->created_at->toIso8601String(),
                ];
            })
            ->values();

        $medicalDataAudit->recordView($user, $enrollment, 'verification.edit');

        return Inertia::render('verification/Edit', [
            'enrollment' => [
                'id' => $enrollment->id,
                'student_name' => $enrollment->student->fullName(),
                'section' => $enrollment->section?->name,
                'status' => $this->statusPayload($current),
                'values' => [
                    'student' => $this->values($enrollment->student, EnrollmentUpdater::STUDENT_FIELDS),
                    'enrollment' => $this->values($enrollment, EnrollmentUpdater::ENROLLMENT_FIELDS),
                    'address' => $this->values($enrollment->address, EnrollmentUpdater::ADDRESS_FIELDS),
                    'parents' => $this->values($enrollment->parents, EnrollmentUpdater::PARENTS_FIELDS),
                    'medical' => $this->values($enrollment->medical, EnrollmentUpdater::MEDICAL_FIELDS),
                    'special_needs' => $this->values($enrollment->specialNeeds, EnrollmentUpdater::SPECIAL_NEEDS_FIELDS),
                ],
            ],
            'canChangeStatus' => $isAdmin,
            // The current status plus the ones it may move to. Admins only.
            'statusOptions' => $isAdmin
                ? array_map(
                    fn (VerificationStatus $status): array => ['value' => $status->value, 'label' => $status->label()],
                    [$current, ...$current->allowedTransitions()],
                )
                : [],
            'choices' => EnrollmentOptions::choices($enrollment),
            'grades' => GradeLevel::options(),
            'sexes' => Sex::options(),
            'lookups' => [
                'mother_tongues' => MotherTongue::query()->orderBy('name')->get(['id', 'name']),
                'religions' => Religion::query()->orderBy('name')->get(['id', 'name']),
                'indigenous_groups' => IndigenousGroup::query()->orderBy('name')->get(['id', 'name']),
            ],
            'history' => $history,
        ]);
    }

    public function update(
        UpdateEnrollmentRequest $request,
        Enrollment $enrollment,
        EnrollmentUpdater $updater,
        EnrollmentAccess $enrollmentAccess,
    ): RedirectResponse {
        /** @var array<string, mixed> $data */
        $data = $request->validated();

        $user = $request->user();

        // The request's authorize() already guarantees a signed-in admin or teacher.
        abort_unless($user instanceof User, 403);
        abort_unless($enrollmentAccess->canView($user, $enrollment), 403);

        $result = $updater->update($enrollment, $data, $user);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $result['section_cleared']
                ? __('Enrollment updated. The student\'s section was cleared.')
                : __('Enrollment updated.'),
        ]);

        if ($user->isTeacher() && $result['section_cleared']) {
            return to_route('verification.index');
        }

        return to_route('verification.edit', $enrollment);
    }

    /**
     * @return array{value: string, label: string, tone: string}
     */
    private function statusPayload(VerificationStatus $status): array
    {
        return ['value' => $status->value, 'label' => $status->label(), 'tone' => $status->tone()];
    }

    /**
     * One record's fields in the shape the form edits: dates as Y-m-d, enums as
     * their stored value, and missing lists as empty lists.
     *
     * @param  list<string>  $fields
     * @return array<string, mixed>
     */
    private function values(?Model $model, array $fields): array
    {
        $values = [];

        foreach ($fields as $field) {
            $value = $model?->getAttribute($field);

            if (in_array($field, EnrollmentUpdater::ARRAY_FIELDS, true)) {
                $values[$field] = is_array($value) ? array_values($value) : [];
            } elseif (in_array($field, EnrollmentUpdater::BOOLEAN_FIELDS, true)) {
                $values[$field] = (bool) $value;
            } elseif ($value instanceof CarbonInterface) {
                $values[$field] = $value->format('Y-m-d');
            } elseif ($value instanceof BackedEnum) {
                $values[$field] = $value->value;
            } else {
                $values[$field] = $value;
            }
        }

        return $values;
    }

    private function summary(AuditLog $log): string
    {
        if ($log->event === AuditLog::EVENT_STATUS_CHANGED) {
            $text = sprintf(
                'Status changed from %s to %s.',
                VerificationStatus::tryFrom((string) $log->old_value)?->label() ?? $log->old_value,
                VerificationStatus::tryFrom((string) $log->new_value)?->label() ?? $log->new_value,
            );

            $cleared = data_get($log->meta, 'section_cleared.name');

            return is_string($cleared) ? $text.' Section '.$cleared.' was cleared.' : $text;
        }

        if ($log->event === AuditLog::EVENT_SECTION_CLEARED) {
            return sprintf('Section %s was cleared because the grade level or school year changed.', $log->old_value);
        }

        if ($log->event === AuditLog::EVENT_MEDICAL_DATA_VIEWED) {
            return 'Medical and special-needs data viewed.';
        }

        return $log->event;
    }

    private function text(mixed $value): ?string
    {
        return is_string($value) && $value !== '' ? $value : null;
    }
}
