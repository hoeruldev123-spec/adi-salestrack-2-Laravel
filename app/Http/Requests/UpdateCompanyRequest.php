<?php

namespace App\Http\Requests;

use App\Enums\EntityStatus;
use App\Enums\Role;
use App\Models\Company;
use App\Support\DuplicateCompanyCheck;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateCompanyRequest extends FormRequest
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
        $isSales = $this->user()?->role?->name === Role::SALES->value;

        return [
            'name' => ['sometimes', 'string', 'max:255'],
            'npwp' => ['nullable', 'string', 'regex:/^\d{15,16}$/'],
            'industry' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string'],
            'status' => $isSales ? ['prohibited'] : ['sometimes', Rule::in(EntityStatus::values())],
        ];
    }

    public function messages(): array
    {
        return [
            'npwp.regex' => 'NPWP harus 15 atau 16 digit.',
            'status.prohibited' => 'Sales tidak dapat mengatur status company.',
        ];
    }

    public function after(): array
    {
        /** @var Company|null $company */
        $company = $this->route('company');

        return [
            fn (Validator $validator) => DuplicateCompanyCheck::apply(
                $validator,
                $this->has('name') ? $this->input('name') : null,
                $this->has('npwp') ? $this->input('npwp') : null,
                $company?->id,
            ),
        ];
    }
}
