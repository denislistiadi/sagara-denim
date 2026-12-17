<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Kebijakan kata sandi yang sama dengan schema pengguna backend.
 */
class PasswordPolicy implements ValidationRule
{
    public const MIN_LENGTH = 8;

    public const MAX_LENGTH = 128;

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            $fail('Kata sandi tidak valid.');

            return;
        }

        if (mb_strlen($value) < self::MIN_LENGTH) {
            $fail('Kata sandi minimal 8 karakter.');

            return;
        }

        if (! preg_match('/\p{L}/u', $value)) {
            $fail('Kata sandi harus memuat huruf.');

            return;
        }

        if (! preg_match('/\d/u', $value)) {
            $fail('Kata sandi harus memuat angka.');
        }
    }
}
