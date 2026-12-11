<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Memverifikasi token Google reCAPTCHA v2 ke endpoint siteverify.
 * Secret key dibaca dari config('services.recaptcha.secret_key').
 */
class Recaptcha implements ValidationRule
{
    public function __construct(private ?string $remoteIp = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || $value === '') {
            $fail('Silakan centang "Saya bukan robot" terlebih dahulu.');

            return;
        }

        $config = config('services.recaptcha');

        try {
            $response = Http::asForm()
                ->timeout((int) ($config['timeout'] ?? 5))
                ->post($config['verify_url'], array_filter([
                    'secret' => $config['secret_key'],
                    'response' => $value,
                    'remoteip' => $this->remoteIp,
                ]));
        } catch (Throwable $e) {
            Log::warning('reCAPTCHA verification request failed', ['error' => $e->getMessage()]);
            $fail('Verifikasi reCAPTCHA tidak dapat dihubungi. Coba lagi beberapa saat.');

            return;
        }

        if (! $response->successful() || $response->json('success') !== true) {
            Log::info('reCAPTCHA verification rejected', [
                'status' => $response->status(),
                'error-codes' => $response->json('error-codes'),
            ]);
            $fail('Verifikasi reCAPTCHA gagal atau kedaluwarsa. Silakan centang ulang "Saya bukan robot".');
        }
    }
}
