<?php

namespace App\Http\Requests;

use App\Enums\EntityStatus;
use App\Models\Company;
use App\Support\DuplicateCompanyCheck;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreCompanyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('npwp')) {
            $this->merge(['npwp' => Company::normalizeNpwp($this->input('npwp'))]);
        }
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'npwp' => ['nullable', 'string', 'regex:/^\d{15,16}$/'],
            'industry' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string'],
            'status' => ['sometimes', Rule::in(EntityStatus::values())],
        ];
    }

    public function messages(): array
    {
        return [
            'npwp.regex' => 'NPWP harus 15 atau 16 digit.',
        ];
    }

    public function after(): array
    {
        return [
            fn (Validator $validator) => DuplicateCompanyCheck::apply(
                $validator,
                $this->input('name'),
                $this->input('npwp'),
                null,
            ),
        ];
    }
}
