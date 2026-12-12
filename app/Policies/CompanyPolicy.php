<?php

namespace App\Policies;

use App\Models\Company;
use App\Models\User;
use App\Support\RoleChecks;

class CompanyPolicy
{
    use RoleChecks;

    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Company $company): bool
    {
        return true;
    }

    /**
     * SALES boleh menambah company (prospek dari leads baru); company tersebut
     * berstatus belum diverifikasi sampai Sales Manager / Admin memverifikasi.
     */
    public function create(User $user): bool
    {
        return $this->canManageMasterData($user) || $this->isSales($user);
    }

    /**
     * SALES hanya boleh mengubah company yang ia buat sendiri dan belum
     * diverifikasi. Setelah diverifikasi, perubahan lewat Manager / Admin.
     */
    public function update(User $user, Company $company): bool
    {
        if ($this->canManageMasterData($user)) {
            return true;
        }

        return $this->isSales($user)
            && $company->created_by === $user->id
            && ! $company->isVerified();
    }

    public function verify(User $user, Company $company): bool
    {
        return $this->canManageMasterData($user);
    }

    public function delete(User $user, Company $company): bool
    {
        return $this->isAdmin($user);
    }
}
