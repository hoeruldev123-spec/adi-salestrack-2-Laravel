<?php

namespace App\Http\Requests;

use App\Enums\ValidationStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ValidateTransactionsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'ids' => ['required', 'array', 'min:1', 'max:500'],
            'ids.*' => ['integer', 'exists:sales_transactions,id'],
            'decision' => ['required', Rule::in([ValidationStatus::VALIDATED->value, ValidationStatus::REJECTED->value])],
            'reason' => ['nullable', 'required_if:decision,'.ValidationStatus::REJECTED->value, 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'ids.required' => 'Pilih minimal satu transaksi.',
            'reason.required_if' => 'Alasan penolakan wajib diisi.',
        ];
    }
}
