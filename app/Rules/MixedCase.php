<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * El texto no puede ir todo en mayúsculas ni todo en minúsculas.
 */
class MixedCase implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $value = (string) $value;

        if ($value === mb_strtoupper($value)) {
            $fail('No utilices únicamente mayúsculas.');
        } elseif ($value === mb_strtolower($value)) {
            $fail('No utilices únicamente minúsculas.');
        }
    }
}
