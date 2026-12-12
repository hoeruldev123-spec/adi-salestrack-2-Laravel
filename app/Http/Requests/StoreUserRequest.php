<?php

namespace App\Http\Requests;

use App\Enums\Gender;
use App\Enums\Role;
use App\Enums\UserStatus;
use App\Models\Role as RoleModel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $roleRules = ['required', 'integer', 'exists:roles,id'];

        // SALES_MANAGER hanya boleh membuat akun SALES (bukan ADMIN/MANAGER),
        // supaya tidak ada jalur eskalasi hak akses.
        if ($this->user()?->role?->name === Role::SALES_MANAGER->value) {
            $salesRoleId = RoleModel::query()->where('name', Role::SALES->value)->value('id');
            $roleRules[] = Rule::in($salesRoleId ? [$salesRoleId] : []);
        }

        return [
            'gender' => ['sometimes', 'nullable', Rule::in(Gender::values())],
            'phone' => ['sometimes', 'nullable', 'string', 'max:30', 'regex:/^[0-9+()\-\s.]{6,30}$/'],
            'position' => ['sometimes', 'nullable', 'string', 'max:100'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role_id' => $roleRules,
            'status' => ['sometimes', Rule::in(UserStatus::values())],
        ];
    }

    public function messages(): array
    {
        return [
            'role_id.in' => 'Sales Manager hanya dapat membuat akun dengan role SALES.',
        ];
    }
}
