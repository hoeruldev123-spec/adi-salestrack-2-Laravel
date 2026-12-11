<?php

namespace App\Http\Requests\Auth;

use App\Rules\Recaptcha;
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
        ];

        if (config('services.recaptcha.enabled')) {
            $rules['recaptcha_token'] = ['required', 'string', new Recaptcha($this->ip())];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'recaptcha_token.required' => 'Silakan centang "Saya bukan robot" terlebih dahulu.',
        ];
    }
}
