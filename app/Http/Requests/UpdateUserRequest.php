<?php

namespace App\Http\Requests;

use App\Enums\Gender;
use App\Enums\Role;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        // Hanya ADMIN yang boleh mengubah role. Status akun boleh diubah ADMIN,
        // atau SALES_MANAGER untuk akun SALES lain (mis. menonaktifkan sales
        // yang keluar). User lain (termasuk saat mengubah datanya sendiri)
        // tidak boleh mengirim field ini, agar tidak bisa menaikkan hak
        // aksesnya sendiri.
        $actor = $this->user();
        $target = $this->route('user');
        $isAdmin = $actor?->role?->name === Role::ADMIN->value;
        $isManagerOnSales = $actor?->role?->name === Role::SALES_MANAGER->value
            && $target instanceof User
            && $target->id !== $actor->id
            && $target->role?->name === Role::SALES->value;

        return [
            'gender' => ['sometimes', 'nullable', Rule::in(Gender::values())],
            'phone' => ['sometimes', 'nullable', 'string', 'max:30', 'regex:/^[0-9+()\-\s.]{6,30}$/'],
            'position' => ['sometimes', 'nullable', 'string', 'max:100'],
            'name' => ['sometimes', 'string', 'max:255'],
            'email' => ['sometimes', 'email', 'max:255', Rule::unique('users', 'email')->ignore($target)],
            // Manager tidak boleh mengganti password akun orang lain.
            'password' => $isManagerOnSales ? ['prohibited'] : ['sometimes', 'string', 'min:8'],
            'role_id' => $isAdmin
                ? ['sometimes', 'integer', 'exists:roles,id']
                : ['prohibited'],
            'status' => $isAdmin || $isManagerOnSales
                ? ['sometimes', Rule::in(UserStatus::values())]
                : ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return [
            'role_id.prohibited' => 'Hanya admin yang dapat mengubah role user.',
            'status.prohibited' => 'Anda tidak dapat mengubah status user ini.',
            'password.prohibited' => 'Sales Manager tidak dapat mengganti password user lain.',
        ];
    }
}
