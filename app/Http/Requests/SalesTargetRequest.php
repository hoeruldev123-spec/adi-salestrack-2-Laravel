<?php

namespace App\Http\Requests;

use App\Enums\Role;
use App\Models\SalesTarget;
use App\Models\User;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SalesTargetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $target = $this->route('sales_target');

        // Saat mengubah, Sales dan tahunnya tetap; hanya nilainya yang diganti.
        if ($target instanceof SalesTarget) {
            return ['target_amount' => ['required', 'numeric', 'min:1', 'max:9999999999999999']];
        }

        return [
            'user_id' => [
                'required',
                'integer',
                function (string $attribute, mixed $value, Closure $fail) {
                    $isSales = User::query()
                        ->whereKey($value)
                        ->whereHas('role', fn ($query) => $query->where('name', Role::SALES->value))
                        ->exists();

                    if (! $isSales) {
                        $fail('Target hanya dapat diberikan kepada pengguna dengan role Sales.');
                    }
                },
                Rule::unique('sales_targets', 'user_id')->where('year', $this->input('year')),
            ],
            'year' => ['required', 'integer', 'between:2020,2100'],
            'target_amount' => ['required', 'numeric', 'min:1', 'max:9999999999999999'],
        ];
    }

    public function messages(): array
    {
        return [
            'user_id.required' => 'Pilih Sales terlebih dahulu.',
            'user_id.unique' => 'Sales ini sudah memiliki target pada tahun tersebut.',
            'year.required' => 'Tahun wajib diisi.',
            'year.between' => 'Tahun tidak valid.',
            'target_amount.required' => 'Nilai target wajib diisi.',
            'target_amount.min' => 'Nilai target harus lebih dari 0.',
        ];
    }
}
