<?php

declare(strict_types=1);

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A handle is the <user> in an agent id (claude@<handle>), so it follows the standard's pattern for that part:
 * lowercase, starting with a letter, then letters, digits, '.', '_' or '-', at most 40 characters.
 */
final class Handle implements ValidationRule
{
    public const string PATTERN = '/^[a-z][a-z0-9._-]{0,39}$/';

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || preg_match(self::PATTERN, $value) !== 1) {
            $fail('The :attribute must be lowercase, start with a letter, and have only letters, digits, ".", "_" or "-" (at most 40).');
        }
    }
}
