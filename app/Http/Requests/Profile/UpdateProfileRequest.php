<?php

namespace App\Http\Requests\Profile;

use App\Enums\Gender;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

/**
 * Edit profil milik sendiri (semua role).
 *
 * Role dan status akun TIDAK boleh diubah lewat endpoint ini; field tersebut
 * ditolak (prohibited) agar tidak ada jalur eskalasi hak akses.
 */
class UpdateProfileRequest extends FormRequest
{
    /** Nama file foto profil yang diizinkan (di public/img-profile). */
    public const AVATAR_PATTERN = '/^[A-Za-z0-9][A-Za-z0-9._-]{0,90}\.(jpe?g|png|webp)$/';

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->user()?->id)],
            'gender' => ['sometimes', 'nullable', Rule::in(Gender::values())],
            'phone' => ['sometimes', 'nullable', 'string', 'max:30', 'regex:/^[0-9+()\-\s.]{6,30}$/'],
            'position' => ['sometimes', 'nullable', 'string', 'max:100'],
            'address' => ['sometimes', 'nullable', 'string', 'max:500'],
            'bio' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'avatar' => ['sometimes', 'nullable', 'string', 'max:100', 'regex:'.self::AVATAR_PATTERN],

            // Ganti password: wajib menyertakan password lama + konfirmasi.
            'password' => ['sometimes', 'nullable', 'string', 'min:8', 'confirmed'],
            'current_password' => [
                'required_with:password',
                'nullable',
                'string',
                function (string $attribute, mixed $value, Closure $fail) {
                    if ($value !== null && ! Hash::check((string) $value, (string) $this->user()?->password)) {
                        $fail('Password lama tidak sesuai.');
                    }
                },
            ],

            'role_id' => ['prohibited'],
            'role' => ['prohibited'],
            'status' => ['prohibited'],
            'email_verified_at' => ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return [
            'role_id.prohibited' => 'Role tidak dapat diubah melalui edit profil.',
            'role.prohibited' => 'Role tidak dapat diubah melalui edit profil.',
            'status.prohibited' => 'Status akun tidak dapat diubah melalui edit profil.',
            'email_verified_at.prohibited' => 'Field ini tidak dapat diubah.',
            'gender.in' => 'Jenis kelamin tidak valid.',
            'phone.regex' => 'Format nomor telepon tidak valid.',
            'avatar.regex' => 'Foto profil tidak valid.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
            'password.min' => 'Password baru minimal 8 karakter.',
            'current_password.required_with' => 'Masukkan password lama untuk mengganti password.',
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nama',
            'phone' => 'nomor telepon',
            'position' => 'jabatan',
            'address' => 'alamat',
            'gender' => 'jenis kelamin',
        ];
    }
}
