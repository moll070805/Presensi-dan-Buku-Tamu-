<?php

namespace App\Rules;

use App\Support\PhoneNumber;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class IndonesianPhone implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || $value === '') {
            $fail('Nomor WhatsApp wajib diisi.');

            return;
        }

        $normalized = PhoneNumber::normalize($value);

        if ($normalized === null || ! PhoneNumber::isMobile($normalized)) {
            $fail('Format nomor WhatsApp tidak valid. Contoh: 081234567890.');
        }
    }
}
