<?php

namespace App\Policies;

use App\Models\User;
use App\Support\RoleChecks;

class UserPolicy
{
    use RoleChecks;

    /** Pengguna dan hak akses hanya dikelola Admin. */
    public function viewAny(User $user): bool
    {
        return $this->isAdmin($user);
    }

    public function view(User $user, ?User $model = null): bool
    {
        return $this->isAdmin($user) || ($model && $user->id === $model->id);
    }

    public function create(User $user): bool
    {
        return $this->isAdmin($user);
    }

    /** Selain Admin, pengguna hanya boleh mengubah datanya sendiri (tanpa role/status). */
    public function update(User $user, User $model): bool
    {
        return $this->isAdmin($user) || $user->id === $model->id;
    }

    public function delete(User $user, User $model): bool
    {
        return $this->isAdmin($user) && $user->id !== $model->id;
    }
}
