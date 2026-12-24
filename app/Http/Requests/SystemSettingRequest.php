<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SystemSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'company_name' => ['required', 'string', 'max:150'],
            'company_address' => ['nullable', 'string', 'max:500'],
            'session_hours' => ['required', 'integer', 'between:1,24'],
            'remember_days' => ['required', 'integer', 'between:1,90'],
            'import_max_rows' => ['required', 'integer', 'between:1,5000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'company_name' => 'nama perusahaan',
            'company_address' => 'alamat perusahaan',
            'session_hours' => 'lama sesi login',
            'remember_days' => 'lama sesi Ingat saya',
            'import_max_rows' => 'batas baris impor',
        ];
    }

    public function messages(): array
    {
        return [
            'required' => ':Attribute wajib diisi.',
            'integer' => ':Attribute harus berupa angka bulat.',
            'between' => ':Attribute harus antara :min dan :max.',
            'max' => ':Attribute maksimal :max karakter.',
        ];
    }
}
