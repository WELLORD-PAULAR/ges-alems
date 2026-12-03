<?php

use App\Enums\VerificationStatus;
use App\Exceptions\StatusChangeNotAllowed;
use App\Models\AuditLog;
use App\Models\Enrollment;
use App\Models\User;
use App\Services\EnrollmentUpdater;

require_once __DIR__.'/Helpers.php';

/*
| changeStatus() is what a one-click Verify or Reject button should call. It
| follows exactly the rules of the edit form and writes the same audit entry.
*/

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
    $this->teacher = User::factory()->teacher()->create();
    $this->updater = app(EnrollmentUpdater::class);
});

test('an admin can make every status change the team agreed, and it is logged', function (VerificationStatus $from, VerificationStatus $to) {
    $enrollment = Enrollment::factory()->create(['verification' => $from]);

    $result = $this->updater->changeStatus($enrollment, $to, $this->admin);

    $log = AuditLog::query()->sole();

    expect($result['status_changed'])->toBeTrue()
        ->and($enrollment->refresh()->verification)->toBe($to)
        ->and($log->event)->toBe(AuditLog::EVENT_STATUS_CHANGED)
        ->and($log->old_value)->toBe($from->value)
        ->and($log->new_value)->toBe($to->value)
        ->and($log->user_id)->toBe($this->admin->id)
        ->and($log->enrollment_id)->toBe($enrollment->id);
})->with(function () {
    foreach (VerificationStatus::cases() as $from) {
        foreach ($from->allowedTransitions() as $to) {
            yield "{$from->label()} to {$to->label()}" => [$from, $to];
        }
    }
});

test('a change the team did not agree is refused, with what is allowed, and nothing changes', function (VerificationStatus $from, VerificationStatus $to) {
    $enrollment = Enrollment::factory()->create(['verification' => $from]);

    expect(fn () => $this->updater->changeStatus($enrollment, $to, $this->admin))
        ->toThrow(StatusChangeNotAllowed::class, "A student who is {$from->label()} cannot be changed to {$to->label()}");

    expect($enrollment->refresh()->verification)->toBe($from)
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

test('only an admin can change a status', function () {
    $enrollment = Enrollment::factory()->create(['verification' => VerificationStatus::Processing]);

    expect(fn () => $this->updater->changeStatus($enrollment, VerificationStatus::Verified, $this->teacher))
        ->toThrow(StatusChangeNotAllowed::class, 'Only an admin can change a student\'s status.');

    expect($enrollment->refresh()->verification)->toBe(VerificationStatus::Processing)
        ->and(AuditLog::query()->count())->toBe(0);
});

test('asking for the status a student already has does nothing and is not an error', function () {
    $enrollment = Enrollment::factory()->create(['verification' => VerificationStatus::Verified]);

    $byAdmin = $this->updater->changeStatus($enrollment, VerificationStatus::Verified, $this->admin);
    $byTeacher = $this->updater->changeStatus($enrollment, VerificationStatus::Verified, $this->teacher);

    expect($byAdmin)->toBe(['status_changed' => false, 'section_cleared' => false])
        ->and($byTeacher)->toBe(['status_changed' => false, 'section_cleared' => false])
        ->and(AuditLog::query()->count())->toBe(0);
});

test('a student who leaves loses their section, and the log says which', function (VerificationStatus $leaving) {
    $enrollment = verifPlaced(VerificationStatus::Verified);

    $result = $this->updater->changeStatus($enrollment, $leaving, $this->admin);

    expect($result)->toBe(['status_changed' => true, 'section_cleared' => true])
        ->and($enrollment->refresh()->section_id)->toBeNull()
        ->and(AuditLog::query()->sole()->meta['section_cleared']['name'])->toBe('3-Peace');
})->with([
    'withdrawn' => [VerificationStatus::Withdrawn],
    'dropped' => [VerificationStatus::Dropped],
    'transferred out' => [VerificationStatus::TransferredOut],
]);

test('other changes keep the section', function () {
    $enrollment = verifPlaced(VerificationStatus::Processing);
    $sectionId = $enrollment->section_id;

    $result = $this->updater->changeStatus($enrollment, VerificationStatus::Verified, $this->admin);

    expect($result)->toBe(['status_changed' => true, 'section_cleared' => false])
        ->and($enrollment->refresh()->section_id)->toBe($sectionId)
        ->and(AuditLog::query()->sole()->meta['section_cleared'])->toBeNull();
});

test('leaving with no section to clear is fine', function () {
    $enrollment = Enrollment::factory()->create(['verification' => VerificationStatus::Verified, 'section_id' => null]);

    $result = $this->updater->changeStatus($enrollment, VerificationStatus::Dropped, $this->admin);

    expect($result)->toBe(['status_changed' => true, 'section_cleared' => false])
        ->and($enrollment->refresh()->verification)->toBe(VerificationStatus::Dropped);
});

test('the log entry names the student and the person who made the change', function () {
    $enrollment = Enrollment::factory()->create(['verification' => VerificationStatus::Processing]);

    $this->updater->changeStatus($enrollment, VerificationStatus::Rejected, $this->admin);

    $log = AuditLog::query()->sole();

    expect($log->meta['name'])->toBe($enrollment->student->fullName())
        ->and($log->meta['actor']['name'])->toBe($this->admin->name)
        ->and($log->meta['actor']['email'])->toBe($this->admin->email);
});

test('the reason is null when the change is allowed or nothing changes, and a sentence when it is not', function () {
    expect(EnrollmentUpdater::statusChangeProblem(VerificationStatus::Processing, VerificationStatus::Verified, $this->admin))->toBeNull()
        ->and(EnrollmentUpdater::statusChangeProblem(VerificationStatus::Verified, VerificationStatus::Verified, $this->teacher))->toBeNull()
        ->and(EnrollmentUpdater::statusChangeProblem(VerificationStatus::Verified, VerificationStatus::Verified, null))->toBeNull()
        ->and(EnrollmentUpdater::statusChangeProblem(VerificationStatus::Processing, VerificationStatus::Verified, $this->teacher))
        ->toBe('Only an admin can change a student\'s status.')
        ->and(EnrollmentUpdater::statusChangeProblem(VerificationStatus::Processing, VerificationStatus::Verified, null))
        ->toBe('Only an admin can change a student\'s status.')
        ->and(EnrollmentUpdater::statusChangeProblem(VerificationStatus::Verified, VerificationStatus::Rejected, $this->admin))
        ->toBe('A student who is Verified cannot be changed to Rejected. Allowed next statuses: Processing, Withdrawn, Transferred Out, Dropped.');
});

test('the edit form and changeStatus() give the same answer to the same request', function () {
    $enrollment = Enrollment::factory()->create(['verification' => VerificationStatus::Verified]);

    $this->actingAs($this->admin)
        ->put(route('verification.update', $enrollment), verifPayload($enrollment, ['verification' => 'REJECTED']))
        ->assertSessionHasErrors('verification');

    $fromForm = session('errors')->first('verification');

    $fromService = null;

    try {
        $this->updater->changeStatus($enrollment, VerificationStatus::Rejected, $this->admin);
    } catch (StatusChangeNotAllowed $exception) {
        $fromService = $exception->getMessage();
    }

    expect($fromService)->not->toBeNull()
        ->and($fromForm)->toBe($fromService);
});

test('a status changed here and one changed on the edit form leave the same kind of log entry', function () {
    $quick = Enrollment::factory()->create(['verification' => VerificationStatus::Processing]);
    $form = Enrollment::factory()->create(['verification' => VerificationStatus::Processing]);

    $this->updater->changeStatus($quick, VerificationStatus::Verified, $this->admin);

    $this->actingAs($this->admin)
        ->put(route('verification.update', $form), verifPayload($form, ['verification' => 'VERIFIED']))
        ->assertSessionHasNoErrors();

    $logs = AuditLog::query()->orderBy('id')->get();

    expect($logs)->toHaveCount(2)
        ->and($logs[0]->event)->toBe($logs[1]->event)
        ->and($logs[0]->old_value)->toBe($logs[1]->old_value)
        ->and($logs[0]->new_value)->toBe($logs[1]->new_value)
        ->and(array_keys($logs[0]->meta))->toBe(array_keys($logs[1]->meta));
});
