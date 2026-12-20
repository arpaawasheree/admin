<?php

namespace App\Support;

use Closure;
use Illuminate\Support\Facades\Hash;

class PasswordPolicy
{
    private const COMMON_PASSWORDS = [
        'administrator1234',
        'admin1234567890',
        'letmeinletmein1',
        'letmein123456789',
        'qwertyuiopasdfgh',
        'password123456',
        'password123456789',
        '1234567890123456',
        'passwordpassword',
        'welcome123456789',
    ];

    public static function rule(?string $existingHash = null): Closure
    {
        return static function (string $attribute, mixed $value, Closure $fail) use ($existingHash): void {
            if (! is_string($value)) {
                return;
            }

            if (mb_strlen($value) < 14) {
                $fail('Password minimal 14 karakter.');

                return;
            }

            $normalized = mb_strtolower(trim($value));
            $isCommon = in_array($normalized, self::COMMON_PASSWORDS, true)
                || preg_match('/^(password|admin|administrator|qwerty|welcome|letmein|changeme|iloveyou|monkey|dragon|football|baseball|secret|trustno1)[!@#$%^&*_.-]*[0-9]{0,12}$/', $normalized)
                || preg_match('/^(?:0123456789|1234567890|9876543210|0987654321)+[0-9]*$/', $normalized)
                || preg_match('/^(.)\1{13,}$/us', $value);

            if (trim($value) === '' || $isCommon) {
                $fail('Password terlalu umum. Pilih password yang lebih unik.');

                return;
            }

            if ($existingHash && Hash::check($value, $existingHash)) {
                $fail('Password baru harus berbeda dari password saat ini.');
            }
        };
    }
}
