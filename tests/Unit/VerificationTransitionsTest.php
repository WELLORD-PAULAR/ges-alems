<?php

use App\Enums\VerificationStatus;

/*
| The status changes the team agreed for Slice 4. If this table changes it
| must be agreed again, so it is written out here in full.
*/

test('each status can move only to the statuses the team agreed', function (VerificationStatus $from, array $allowed) {
    expect($from->allowedTransitions())->toEqualCanonicalizing($allowed);
})->with([
    'processing' => [VerificationStatus::Processing, [
        VerificationStatus::Verified,
        VerificationStatus::Rejected,
        VerificationStatus::Withdrawn,
        VerificationStatus::TransferredIn,
        VerificationStatus::Dropped,
    ]],
    'verified' => [VerificationStatus::Verified, [
        VerificationStatus::Processing,
        VerificationStatus::Withdrawn,
        VerificationStatus::TransferredOut,
        VerificationStatus::Dropped,
    ]],
    'rejected' => [VerificationStatus::Rejected, [
        VerificationStatus::Processing,
        VerificationStatus::Withdrawn,
    ]],
    'withdrawn' => [VerificationStatus::Withdrawn, [VerificationStatus::Processing]],
    'transferred in' => [VerificationStatus::TransferredIn, [
        VerificationStatus::Processing,
        VerificationStatus::Verified,
        VerificationStatus::Withdrawn,
        VerificationStatus::TransferredOut,
        VerificationStatus::Dropped,
    ]],
    'transferred out' => [VerificationStatus::TransferredOut, [VerificationStatus::Processing]],
    'dropped' => [VerificationStatus::Dropped, [VerificationStatus::Processing]],
]);

test('the three paths added to the first draft are allowed', function () {
    expect(VerificationStatus::Verified->canTransitionTo(VerificationStatus::Processing))->toBeTrue()
        ->and(VerificationStatus::Processing->canTransitionTo(VerificationStatus::TransferredIn))->toBeTrue()
        ->and(VerificationStatus::TransferredIn->canTransitionTo(VerificationStatus::Processing))->toBeTrue();
});

test('a status is never listed as a move to itself', function () {
    foreach (VerificationStatus::cases() as $status) {
        expect($status->allowedTransitions())->not->toContain($status)
            ->and($status->canTransitionTo($status))->toBeFalse();
    }
});

test('every other status can be put back to Processing, so no change is a dead end', function () {
    foreach (VerificationStatus::cases() as $status) {
        if ($status !== VerificationStatus::Processing) {
            expect($status->canTransitionTo(VerificationStatus::Processing))->toBeTrue();
        }
    }
});

test('only the statuses that mean the student has left release their section', function () {
    expect(VerificationStatus::Withdrawn->releasesSection())->toBeTrue()
        ->and(VerificationStatus::Dropped->releasesSection())->toBeTrue()
        ->and(VerificationStatus::TransferredOut->releasesSection())->toBeTrue()
        ->and(VerificationStatus::Processing->releasesSection())->toBeFalse()
        ->and(VerificationStatus::Verified->releasesSection())->toBeFalse()
        ->and(VerificationStatus::Rejected->releasesSection())->toBeFalse()
        ->and(VerificationStatus::TransferredIn->releasesSection())->toBeFalse();
});
