<?php

namespace App\Policies;

use App\Models\ForecastRun;
use App\Models\User;
use App\Support\RoleChecks;

class ForecastRunPolicy
{
    use RoleChecks;

    /**
     * Forecast hanya dikelola Manager Sales. Sales melihat hasil yang sudah
     * dipublikasikan lewat PublishedForecastController.
     */
    public function viewAny(User $user): bool
    {
        return $this->isManager($user);
    }

    public function view(User $user, ForecastRun $run): bool
    {
        return $this->isManager($user);
    }

    public function create(User $user): bool
    {
        return $this->isManager($user);
    }

    /** Hanya nama forecast yang dapat diubah (lihat ForecastRunController::rename). */
    public function update(User $user, ForecastRun $run): bool
    {
        return $this->isManager($user);
    }

    public function publish(User $user, ForecastRun $run): bool
    {
        return $this->isManager($user);
    }

    public function delete(User $user, ForecastRun $run): bool
    {
        return $this->isManager($user);
    }
}
