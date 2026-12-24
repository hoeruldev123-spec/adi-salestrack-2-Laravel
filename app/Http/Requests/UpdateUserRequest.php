<?php

namespace App\Http\Requests;

use App\Enums\Gender;
use App\Enums\Role;
use App\Enums\UserStatus;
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
        // Role dan status akun hanya boleh diubah Admin. Pengguna lain yang
        // mengubah datanya sendiri tidak boleh mengirim field ini, agar tidak
        // bisa menaikkan hak aksesnya sendiri.
        $target = $this->route('user');
        $isAdmin = $this->user()?->role?->name === Role::ADMIN->value;

        return [
            'gender' => ['sometimes', 'nullable', Rule::in(Gender::values())],
            'phone' => ['sometimes', 'nullable', 'string', 'max:30', 'regex:/^[0-9+()\-\s.]{6,30}$/'],
            'position' => ['sometimes', 'nullable', 'string', 'max:100'],
            'name' => ['sometimes', 'string', 'max:255'],
            'email' => ['sometimes', 'email', 'max:255', Rule::unique('users', 'email')->ignore($target)],
            'password' => ['sometimes', 'string', 'min:8'],
            'role_id' => $isAdmin
                ? ['sometimes', 'integer', 'exists:roles,id']
                : ['prohibited'],
            'status' => $isAdmin
                ? ['sometimes', Rule::in(UserStatus::values())]
                : ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return [
            'role_id.prohibited' => 'Hanya admin yang dapat mengubah role user.',
            'status.prohibited' => 'Anda tidak dapat mengubah status user ini.',
        ];
    }
}
