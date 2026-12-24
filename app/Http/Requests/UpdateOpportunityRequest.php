<?php

namespace App\Http\Requests;

use App\Enums\OpportunityStage;
use App\Enums\OpportunityStatus;
use App\Models\Company;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateOpportunityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'company_id' => ['sometimes', 'nullable', 'integer', 'exists:companies,id'],
            'principal_id' => ['sometimes', 'nullable', 'integer', 'exists:principals,id'],
            'title' => ['sometimes', 'string', 'max:255'],
            'project_name' => ['sometimes', 'string', 'max:200'],
            'client_name' => ['sometimes', 'nullable', 'string', 'max:200'],
            'description' => ['sometimes', 'nullable', 'string'],
            'value' => ['sometimes', 'numeric', 'min:0'],
            'estimated_value' => ['sometimes', 'numeric', 'min:0'],
            'stage' => ['sometimes', Rule::in(OpportunityStage::values())],
            'progress' => ['sometimes', 'nullable', 'string', 'max:100'],
            'status' => ['sometimes', Rule::in(OpportunityStatus::values())],
            'probability' => ['sometimes', 'nullable', 'numeric', 'between:0,100'],
            'sa_pic' => ['sometimes', 'nullable', 'string', 'max:150'],
            'license_type' => ['sometimes', 'nullable', 'string', 'max:50'],
            'deal_registration' => ['sometimes', 'nullable', 'string', 'max:100'],
            'closing_date' => ['sometimes', 'nullable', 'date'],
            'expected_close_date' => ['sometimes', 'nullable', 'date'],
            'actual_closing_date' => ['sometimes', 'nullable', 'date'],
            'source' => ['sometimes', 'nullable', 'string', 'max:100'],
            'remarks' => ['sometimes', 'nullable', 'string'],
            'items' => ['sometimes', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.price_list_id' => ['nullable', 'integer', 'exists:price_lists,id'],
            'items.*.item_description' => ['nullable', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.01'],
            'items.*.unit_price' => ['nullable', 'numeric', 'min:0'],
            'items.*.discount' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($this->filled('client_name') && $this->has('company_id') && ! $this->filled('company_id')) {
                    $validator->errors()->add(
                        'client_name',
                        'Pelanggan belum terdaftar. Minta Admin menambahkannya di Master Pelanggan.'
                    );
                }
            },
        ];
    }

    protected function prepareForValidation(): void
    {
        if (! $this->has('company_id') && $this->filled('client_name')) {
            // Pelanggan dikelola Admin; di sini hanya mencocokkan yang sudah terdaftar.
            $company = Company::findByName((string) $this->input('client_name'));
            $this->merge(['company_id' => $company?->id]);
        }

        if (! $this->filled('client_name') && $this->filled('company_id')) {
            $company = Company::find($this->input('company_id'));
            if ($company) {
                $this->merge(['client_name' => $company->name]);
            }
        }

        if (! $this->has('title') && $this->has('project_name')) {
            $this->merge(['title' => $this->input('project_name')]);
        }

        if (! $this->has('project_name') && $this->has('title')) {
            $this->merge(['project_name' => $this->input('title')]);
        }

        if (! $this->has('value') && $this->has('estimated_value')) {
            $this->merge(['value' => $this->input('estimated_value')]);
        }

        if (! $this->has('estimated_value') && $this->has('value')) {
            $this->merge(['estimated_value' => $this->input('value')]);
        }

        if (! $this->has('progress') && $this->has('stage')) {
            $this->merge(['progress' => $this->input('stage')]);
        }

        if (! $this->has('expected_close_date') && $this->has('closing_date')) {
            $this->merge(['expected_close_date' => $this->input('closing_date')]);
        }

        if (! $this->has('closing_date') && $this->has('expected_close_date')) {
            $this->merge(['closing_date' => $this->input('expected_close_date')]);
        }
    }
}
