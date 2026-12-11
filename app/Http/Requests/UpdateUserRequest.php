<?php

namespace App\Http\Requests;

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
        // Hanya ADMIN yang boleh mengubah role dan status akun. User lain
        // (termasuk saat mengubah datanya sendiri) tidak boleh mengirim field
        // ini, agar tidak bisa menaikkan hak aksesnya sendiri.
        $isAdmin = $this->user()?->role?->name === Role::ADMIN->value;

        return [
            'name' => ['sometimes', 'string', 'max:255'],
            'email' => ['sometimes', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->route('user'))],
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
            'status.prohibited' => 'Hanya admin yang dapat mengubah status user.',
        ];
    }
}
