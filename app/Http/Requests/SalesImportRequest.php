<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SalesImportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'extensions:csv', 'mimes:csv,txt', 'max:5120'],
        ];
    }

    public function messages(): array
    {
        return [
            'file.required' => 'Pilih file CSV terlebih dahulu.',
            'file.extensions' => 'Format file tidak sesuai. Gunakan file CSV.',
            'file.mimes' => 'Format file tidak sesuai. Gunakan file CSV.',
            'file.max' => 'Ukuran file maksimal 5 MB.',
        ];
    }
}
