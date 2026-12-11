<?php

namespace App\Http\Requests\Auth;

use App\Rules\Recaptcha;
use Illuminate\Foundation\Http\FormRequest;

class VerifyCaptchaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'recaptcha_token' => ['required', 'string', new Recaptcha($this->ip())],
        ];
    }

    public function messages(): array
    {
        return [
            'recaptcha_token.required' => 'Silakan centang "Saya bukan robot" terlebih dahulu.',
        ];
    }
}
