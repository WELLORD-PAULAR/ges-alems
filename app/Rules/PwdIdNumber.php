<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A Philippine PWD ID number in its printed form, RR-PPMM-BBB-NNNNNNN:
 * 2 digits, 4 digits, 3 digits and 7 digits, joined by hyphens (19 characters).
 * 13-7404-000-0000001 passes. Anything else is rejected: no hyphens, other
 * lengths, letters, spaces, or extra characters.
 *
 * Blank is not this rule's concern. Pair it with "nullable" when the number
 * is optional.
 */
class PwdIdNumber implements ValidationRule
{
    public const PATTERN = '/\A\d{2}-\d{4}-\d{3}-\d{7}\z/';

    public static function isValid(mixed $value): bool
    {
        return is_string($value) && preg_match(self::PATTERN, $value) === 1;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! self::isValid($value)) {
            $fail('The PWD ID number must use the format 00-0000-000-0000000 (2, 4, 3 and 7 digits separated by hyphens).');
        }
    }
}
