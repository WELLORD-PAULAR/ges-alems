<?php

use App\Rules\PwdIdNumber;

test('a PWD ID number is only accepted as 2-4-3-7 digits joined by hyphens', function (mixed $value, bool $valid) {
    expect(PwdIdNumber::isValid($value))->toBe($valid);

    $failed = false;
    (new PwdIdNumber)->validate('pwd_id_number', $value, function () use (&$failed): void {
        $failed = true;
    });

    expect($failed)->toBe(! $valid);
})->with([
    'valid' => ['13-7404-000-0000001', true],
    'valid, other digits' => ['07-2201-123-9876543', true],
    'no hyphens' => ['1374040000000001', false],
    'wrong hyphen positions' => ['137-404-000-0000001', false],
    'too short' => ['13-7404-000-000001', false],
    'too long' => ['13-7404-000-00000011', false],
    'letters' => ['13-7404-000-000000A', false],
    'leading space' => [' 13-7404-000-0000001', false],
    'trailing newline' => ["13-7404-000-0000001\n", false],
    'inner spaces' => ['13 7404 000 0000001', false],
    'underscore separators' => ['13_7404_000_0000001', false],
    'extra text' => ['13-7404-000-0000001 PWD', false],
    'fullwidth digits' => ['１３-7404-000-0000001', false],
    'empty string' => ['', false],
    'integer' => [1374040000000001, false],
    'array' => [['13-7404-000-0000001'], false],
    'null' => [null, false],
]);
