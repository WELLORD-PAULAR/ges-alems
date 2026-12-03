<?php

use App\Enums\GradeLevel;
use App\Enums\VerificationStatus;
use App\Models\AuditLog;
use App\Models\Enrollment;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

require_once __DIR__.'/Helpers.php';

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
    $this->teacher = User::factory()->teacher()->create();
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function statusPayload(Enrollment $enrollment, ?string $status, array $overrides = []): array
{
    return verifPayload($enrollment, array_merge(['verification' => $status], $overrides));
}

/*
|--------------------------------------------------------------------------
| Who may change a status
|--------------------------------------------------------------------------
*/

test('a teacher cannot change a status, even by sending the field by hand', function () {
    $enrollment = Enrollment::factory()->create(['verification' => VerificationStatus::Processing]);
    assignTeacherToEnrollment($this->teacher, $enrollment);

    $this->actingAs($this->teacher)
        ->put(route('verification.update', $enrollment), statusPayload($enrollment, 'VERIFIED'))
        ->assertSessionHasErrors(['verification' => 'Only an admin can change a student\'s status.']);

    expect($enrollment->refresh()->verification)->toBe(VerificationStatus::Processing)
        ->and(AuditLog::query()->count())->toBe(0);
});

test('a teacher can still save details, with the status left out, blank or unchanged', function (?string $status) {
    $enrollment = Enrollment::factory()->create(['verification' => VerificationStatus::Verified]);
    assignTeacherToEnrollment($this->teacher, $enrollment);

    $this->actingAs($this->teacher)
        ->put(route('verification.update', $enrollment), statusPayload($enrollment, $status, [
            'student' => ['first_name' => 'Anna'],
        ]))
        ->assertSessionHasNoErrors();

    expect($enrollment->student->refresh()->first_name)->toBe('Anna')
        ->and($enrollment->refresh()->verification)->toBe(VerificationStatus::Verified)
        ->and(AuditLog::query()->count())->toBe(0);
})->with([
    'left out' => [null],
    'blank' => [''],
    'unchanged' => ['VERIFIED'],
]);

/*
|--------------------------------------------------------------------------
| The agreed transitions
|--------------------------------------------------------------------------
*/

test('an admin can make every status change the team agreed', function (VerificationStatus $from, VerificationStatus $to) {
    $enrollment = Enrollment::factory()->create(['verification' => $from]);

    $this->actingAs($this->admin)
        ->put(route('verification.update', $enrollment), statusPayload($enrollment, $to->value))
        ->assertSessionHasNoErrors();

    expect($enrollment->refresh()->verification)->toBe($to);

    $log = AuditLog::query()->sole();

    expect($log->event)->toBe(AuditLog::EVENT_STATUS_CHANGED)
        ->and($log->old_value)->toBe($from->value)
        ->and($log->new_value)->toBe($to->value);
})->with(function () {
    foreach (VerificationStatus::cases() as $from) {
        foreach ($from->allowedTransitions() as $to) {
            yield "{$from->label()} to {$to->label()}" => [$from, $to];
        }
    }
});

test('an admin cannot make a status change the team did not agree', function (VerificationStatus $from, VerificationStatus $to) {
    $enrollment = Enrollment::factory()->create(['verification' => $from]);

    $this->actingAs($this->admin)
        ->put(route('verification.update', $enrollment), statusPayload($enrollment, $to->value))
        ->assertSessionHasErrors('verification');

    $message = session('errors')->first('verification');

    expect($message)->toContain("A student who is {$from->label()} cannot be changed to {$to->label()}")
        ->and($enrollment->refresh()->verification)->toBe($from)
        ->and(AuditLog::query()->count())->toBe(0);
})->with(function () {
    foreach (VerificationStatus::cases() as $from) {
        foreach (VerificationStatus::cases() as $to) {
            if ($to !== $from && ! $from->canTransitionTo($to)) {
                yield "{$from->label()} to {$to->label()}" => [$from, $to];
            }
        }
    }
});

test('the error lists the statuses that are allowed', function () {
    $enrollment = Enrollment::factory()->create(['verification' => VerificationStatus::Verified]);

    $this->actingAs($this->admin)
        ->put(route('verification.update', $enrollment), statusPayload($enrollment, 'REJECTED'))
        ->assertSessionHasErrors('verification');

    expect(session('errors')->first('verification'))
        ->toContain('Allowed next statuses: Processing, Withdrawn, Transferred Out, Dropped.');
});

test('saving with the same status is not a change', function () {
    $enrollment = Enrollment::factory()->create(['verification' => VerificationStatus::Verified]);

    $this->actingAs($this->admin)
        ->put(route('verification.update', $enrollment), statusPayload($enrollment, 'VERIFIED', [
            'student' => ['first_name' => 'Anna'],
        ]))
        ->assertSessionHasNoErrors();

    expect($enrollment->student->refresh()->first_name)->toBe('Anna')
        ->and(AuditLog::query()->count())->toBe(0);
});

test('a blank status leaves the status alone and an unknown one is an error', function () {
    $enrollment = Enrollment::factory()->create(['verification' => VerificationStatus::Verified]);

    $this->actingAs($this->admin)
        ->put(route('verification.update', $enrollment), statusPayload($enrollment, ''))
        ->assertSessionHasNoErrors();

    $this->put(route('verification.update', $enrollment), statusPayload($enrollment, 'NONSENSE'))
        ->assertSessionHasErrors('verification');

    $this->put(route('verification.update', $enrollment), statusPayload($enrollment, 'pending'))
        ->assertSessionHasErrors('verification');

    expect($enrollment->refresh()->verification)->toBe(VerificationStatus::Verified);
});

test('a failed status change saves nothing else either', function () {
    $enrollment = Enrollment::factory()->create(['verification' => VerificationStatus::Verified]);
    $original = $enrollment->student->first_name;

    $this->actingAs($this->admin)
        ->put(route('verification.update', $enrollment), statusPayload($enrollment, 'REJECTED', [
            'student' => ['first_name' => 'Changed'],
        ]))
        ->assertSessionHasErrors('verification');

    expect($enrollment->student->refresh()->first_name)->toBe($original);
});

/*
|--------------------------------------------------------------------------
| Leaving school clears the section
|--------------------------------------------------------------------------
*/

test('a student who leaves loses their section', function (VerificationStatus $leaving) {
    $enrollment = verifPlaced(VerificationStatus::Verified);

    $this->actingAs($this->admin)
        ->put(route('verification.update', $enrollment), statusPayload($enrollment, $leaving->value))
        ->assertSessionHasNoErrors();

    expect($enrollment->refresh()->section_id)->toBeNull();

    $log = AuditLog::query()->sole();

    expect($log->new_value)->toBe($leaving->value)
        ->and($log->meta['section_cleared']['name'])->toBe('3-Peace');
})->with([
    'withdrawn' => [VerificationStatus::Withdrawn],
    'dropped' => [VerificationStatus::Dropped],
    'transferred out' => [VerificationStatus::TransferredOut],
]);

test('other status changes keep the section', function (VerificationStatus $from, VerificationStatus $to) {
    $enrollment = verifPlaced($from);
    $sectionId = $enrollment->section_id;

    $this->actingAs($this->admin)
        ->put(route('verification.update', $enrollment), statusPayload($enrollment, $to->value))
        ->assertSessionHasNoErrors();

    expect($enrollment->refresh()->section_id)->toBe($sectionId)
        ->and(AuditLog::query()->sole()->meta['section_cleared'])->toBeNull();
})->with([
    'processing to verified' => [VerificationStatus::Processing, VerificationStatus::Verified],
    'verified back to processing' => [VerificationStatus::Verified, VerificationStatus::Processing],
    'processing to rejected' => [VerificationStatus::Processing, VerificationStatus::Rejected],
]);

test('leaving with no section to clear is fine', function () {
    $enrollment = Enrollment::factory()->create(['verification' => VerificationStatus::Verified, 'section_id' => null]);

    $this->actingAs($this->admin)
        ->put(route('verification.update', $enrollment), statusPayload($enrollment, 'DROPPED'))
        ->assertSessionHasNoErrors();

    expect($enrollment->refresh()->verification)->toBe(VerificationStatus::Dropped)
        ->and(AuditLog::query()->sole()->meta['section_cleared'])->toBeNull();
});

test('a student who is coming back is not placed back in a section', function () {
    $enrollment = verifPlaced(VerificationStatus::Verified);

    $this->actingAs($this->admin);

    $this->put(route('verification.update', $enrollment), statusPayload($enrollment, 'WITHDRAWN'));
    $this->put(route('verification.update', $enrollment), statusPayload($enrollment, 'PROCESSING'));

    // The section is gone and stays gone until the student is sectioned again.
    expect($enrollment->refresh()->section_id)->toBeNull()
        ->and($enrollment->verification)->toBe(VerificationStatus::Processing);
});

/*
|--------------------------------------------------------------------------
| A section that no longer fits
|--------------------------------------------------------------------------
*/

test('changing the grade level clears a section that no longer fits', function () {
    $enrollment = verifPlaced(VerificationStatus::Verified, GradeLevel::Grade3);
    assignTeacherToEnrollment($this->teacher, $enrollment);

    $this->actingAs($this->teacher)
        ->put(route('verification.update', $enrollment), verifPayload($enrollment, [
            'enrollment' => ['grade_level' => '4'],
        ]))
        ->assertSessionHasNoErrors();

    expect($enrollment->refresh()->section_id)->toBeNull();

    $log = AuditLog::query()->sole();

    expect($log->event)->toBe(AuditLog::EVENT_SECTION_CLEARED)
        ->and($log->old_value)->toBe('3-Peace')
        ->and($log->user_id)->toBe($this->teacher->id);
});

test('changing the school year clears a section that no longer fits', function () {
    $enrollment = verifPlaced(VerificationStatus::Verified, GradeLevel::Grade3);

    $this->actingAs($this->admin)
        ->put(route('verification.update', $enrollment), verifPayload($enrollment, [
            'enrollment' => ['school_year' => '2025-2026'],
        ]))
        ->assertSessionHasNoErrors();

    expect($enrollment->refresh()->section_id)->toBeNull()
        ->and(AuditLog::query()->sole()->event)->toBe(AuditLog::EVENT_SECTION_CLEARED);
});

test('other edits keep the section and write nothing to the audit log', function () {
    $enrollment = verifPlaced(VerificationStatus::Verified, GradeLevel::Grade3);
    assignTeacherToEnrollment($this->teacher, $enrollment);
    $sectionId = $enrollment->section_id;

    $this->actingAs($this->teacher)
        ->put(route('verification.update', $enrollment), verifPayload($enrollment, [
            'student' => ['first_name' => 'Anna'],
            'enrollment' => ['lrn' => '123456789012'],
        ]))
        ->assertSessionHasNoErrors();

    expect($enrollment->refresh()->section_id)->toBe($sectionId)
        ->and(AuditLog::query()->count())->toBe(0);
});

test('leaving and changing grade together is recorded once, as the status change', function () {
    $enrollment = verifPlaced(VerificationStatus::Verified, GradeLevel::Grade3);

    $this->actingAs($this->admin)
        ->put(route('verification.update', $enrollment), statusPayload($enrollment, 'WITHDRAWN', [
            'enrollment' => ['grade_level' => '4'],
        ]))
        ->assertSessionHasNoErrors();

    $log = AuditLog::query()->sole();

    expect($log->event)->toBe(AuditLog::EVENT_STATUS_CHANGED)
        ->and($log->meta['section_cleared']['name'])->toBe('3-Peace');
});

/*
|--------------------------------------------------------------------------
| The audit log
|--------------------------------------------------------------------------
*/

test('a status change records who did it, what changed and when', function () {
    $enrollment = Enrollment::factory()->create(['verification' => VerificationStatus::Processing]);

    $this->actingAs($this->admin)
        ->put(route('verification.update', $enrollment), statusPayload($enrollment, 'VERIFIED'))
        ->assertSessionHasNoErrors();

    $log = AuditLog::query()->sole();

    expect($log->user_id)->toBe($this->admin->id)
        ->and($log->enrollment_id)->toBe($enrollment->id)
        ->and($log->event)->toBe('enrollment.status_changed')
        ->and($log->old_value)->toBe('PROCESSING')
        ->and($log->new_value)->toBe('VERIFIED')
        ->and($log->meta['name'])->toBe($enrollment->student->fullName())
        ->and($log->meta['actor']['name'])->toBe($this->admin->name)
        ->and($log->meta['actor']['email'])->toBe($this->admin->email)
        ->and($log->created_at->diffInSeconds(now(), true))->toBeLessThan(60);
});

test('every status change gets its own entry', function () {
    $enrollment = Enrollment::factory()->create(['verification' => VerificationStatus::Processing]);

    $this->actingAs($this->admin);

    $this->put(route('verification.update', $enrollment), statusPayload($enrollment, 'VERIFIED'));
    $this->put(route('verification.update', $enrollment), statusPayload($enrollment, 'PROCESSING'));
    $this->put(route('verification.update', $enrollment), statusPayload($enrollment, 'REJECTED'));

    expect(AuditLog::query()->orderBy('id')->get()->map(fn (AuditLog $log): string => "{$log->old_value}>{$log->new_value}")->all())
        ->toBe(['PROCESSING>VERIFIED', 'VERIFIED>PROCESSING', 'PROCESSING>REJECTED']);
});

test('the recent changes on the edit page read clearly, newest first, and stop at ten', function () {
    $enrollment = Enrollment::factory()->create();

    foreach (range(1, 12) as $day) {
        AuditLog::factory()->create([
            'enrollment_id' => $enrollment->id,
            'user_id' => $this->admin->id,
            'old_value' => 'PROCESSING',
            'new_value' => $day === 12 ? 'DROPPED' : 'VERIFIED',
            'meta' => $day === 12 ? ['section_cleared' => ['id' => 1, 'name' => '3-Peace']] : null,
            'created_at' => now()->subDays(13 - $day),
        ]);
    }

    assignTeacherToEnrollment($this->teacher, $enrollment);

    $this->actingAs($this->teacher)
        ->get(route('verification.edit', $enrollment))
        ->assertInertia(fn (Assert $page) => $page
            ->has('history', 10)
            ->where('history.0.summary', 'Status changed from Processing to Dropped. Section 3-Peace was cleared.')
            ->where('history.0.who', $this->admin->name)
            ->where('history.1.summary', 'Status changed from Processing to Verified.'));
});

test('the history shows a cleared section in plain words', function () {
    $enrollment = Enrollment::factory()->create();
    AuditLog::factory()->create([
        'enrollment_id' => $enrollment->id,
        'event' => AuditLog::EVENT_SECTION_CLEARED,
        'old_value' => '3-Peace',
        'new_value' => null,
    ]);

    $this->actingAs($this->admin)
        ->get(route('verification.edit', $enrollment))
        ->assertInertia(fn (Assert $page) => $page
            ->where('history.0.summary', 'Section 3-Peace was cleared because the grade level or school year changed.'));
});

test('a log entry outlives the account and the enrollment it refers to', function () {
    $actor = User::factory()->admin()->create(['name' => 'Registrar Rosa']);
    $enrollment = Enrollment::factory()->create(['verification' => VerificationStatus::Processing]);

    $this->actingAs($actor)
        ->put(route('verification.update', $enrollment), statusPayload($enrollment, 'VERIFIED'))
        ->assertSessionHasNoErrors();

    $actor->delete();
    $enrollment->delete();

    $log = AuditLog::query()->sole();

    expect($log->user_id)->toBeNull()
        ->and($log->enrollment_id)->toBeNull()
        ->and($log->meta['actor']['name'])->toBe('Registrar Rosa')
        ->and($log->meta['name'])->not->toBeEmpty();
});

test('the history still names the person after their account is deleted', function () {
    $actor = User::factory()->admin()->create(['name' => 'Registrar Rosa']);
    $enrollment = Enrollment::factory()->create(['verification' => VerificationStatus::Processing]);

    $this->actingAs($actor)->put(route('verification.update', $enrollment), statusPayload($enrollment, 'VERIFIED'));
    $actor->delete();

    $this->actingAs($this->admin)
        ->get(route('verification.edit', $enrollment))
        ->assertInertia(fn (Assert $page) => $page->where('history.0.who', 'Registrar Rosa'));
});

test('an audit log entry is written once and has no update time', function () {
    $log = AuditLog::factory()->create();

    expect($log->getUpdatedAtColumn())->toBeNull()
        ->and($log->created_at)->not->toBeNull()
        ->and($log->user)->toBeInstanceOf(User::class)
        ->and($log->enrollment)->toBeInstanceOf(Enrollment::class);
});
