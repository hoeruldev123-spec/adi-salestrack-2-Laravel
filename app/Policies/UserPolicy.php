<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\User;
use App\Support\RoleChecks;

class UserPolicy
{
    use RoleChecks;

    public function viewAny(User $user): bool
    {
        return $this->isAdmin($user) || $this->isManager($user);
    }

    public function view(User $user, ?User $model = null): bool
    {
        return $this->isViewer($user) || ($model && $user->id === $model->id);
    }

    /**
     * ADMIN membuat akun role apa pun. SALES_MANAGER hanya boleh membuat akun
     * SALES (dibatasi di StoreUserRequest).
     */
    public function create(User $user): bool
    {
        return $this->isAdmin($user) || $this->isManager($user);
    }

    /**
     * - ADMIN: semua user.
     * - Siapa pun: datanya sendiri (tanpa role/status, lihat UpdateUserRequest).
     * - SALES_MANAGER: akun SALES (mis. menonaktifkan sales yang keluar),
     *   tanpa bisa mengubah role.
     */
    public function update(User $user, User $model): bool
    {
        return $this->isAdmin($user)
            || $user->id === $model->id
            || ($this->isManager($user) && $model->role?->name === Role::SALES->value);
    }

    public function delete(User $user, User $model): bool
    {
        return $this->isAdmin($user) && $user->id !== $model->id;
    }
}
