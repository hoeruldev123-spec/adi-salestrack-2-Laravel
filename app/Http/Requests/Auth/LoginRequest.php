<?php

namespace App\Http\Requests\Auth;

use App\Support\CaptchaPass;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $rules = [
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'remember' => ['sometimes', 'boolean'],
        ];

        if (config('services.recaptcha.enabled')) {
            // Tiket dari POST /auth/captcha (verifikasi reCAPTCHA sebelum halaman login).
            $rules['captcha_pass'] = ['required', 'string', function (string $attribute, mixed $value, Closure $fail) {
                if (! CaptchaPass::isValid($value, $this->ip())) {
                    $fail('Verifikasi keamanan sudah kedaluwarsa. Silakan verifikasi ulang.');
                }
            }];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'captcha_pass.required' => 'Silakan selesaikan verifikasi keamanan terlebih dahulu.',
        ];
    }
}
