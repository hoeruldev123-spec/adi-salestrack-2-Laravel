<?php

namespace App\Support;

use App\Enums\Role;
use App\Models\User;

trait RoleChecks
{
    public function isAdmin(User $user): bool
    {
        return $user->role?->name === Role::ADMIN->value;
    }

    public function isSales(User $user): bool
    {
        return $user->role?->name === Role::SALES->value;
    }

    public function isManager(User $user): bool
    {
        return $user->role?->name === Role::SALES_MANAGER->value;
    }

    /**
     * Boleh melihat data penjualan seluruh Sales (tanpa mengubahnya).
     */
    public function isViewer(User $user): bool
    {
        return $this->isAdmin($user) || $this->isManager($user);
    }

    /**
     * Master data (produk, principal, kategori, pelanggan, price list, dst)
     * hanya dikelola Admin.
     */
    public function canManageMasterData(User $user): bool
    {
        return $this->isAdmin($user);
    }
}
