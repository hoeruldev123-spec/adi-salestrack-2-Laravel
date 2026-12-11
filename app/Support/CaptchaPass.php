<?php

namespace App\Support;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;

/**
 * "Tiket" verifikasi reCAPTCHA berumur pendek.
 *
 * Pengguna memverifikasi reCAPTCHA satu kali di halaman verifikasi
 * (POST /auth/captcha). Server lalu menerbitkan tiket terenkripsi (APP_KEY)
 * yang terikat ke IP dan memiliki waktu kedaluwarsa. Endpoint login
 * mewajibkan tiket ini, sehingga reCAPTCHA tetap ditegakkan di server.
 */
class CaptchaPass
{
    public static function ttlMinutes(): int
    {
        return max(1, (int) config('services.recaptcha.pass_ttl', 10));
    }

    /** @return array{pass: string, expires_at: string} */
    public static function issue(?string $ip): array
    {
        $expiresAt = now()->addMinutes(self::ttlMinutes());

        $pass = Crypt::encryptString(json_encode([
            'purpose' => 'login-captcha',
            'ip' => $ip,
            'exp' => $expiresAt->getTimestamp(),
        ]));

        return ['pass' => $pass, 'expires_at' => $expiresAt->toIso8601String()];
    }

    public static function isValid(mixed $pass, ?string $ip): bool
    {
        if (! is_string($pass) || $pass === '') {
            return false;
        }

        try {
            $data = json_decode(Crypt::decryptString($pass), true);
        } catch (DecryptException) {
            return false;
        }

        return is_array($data)
            && ($data['purpose'] ?? null) === 'login-captcha'
            && ($data['ip'] ?? null) === $ip
            && is_int($data['exp'] ?? null)
            && $data['exp'] >= now()->getTimestamp();
    }
}
