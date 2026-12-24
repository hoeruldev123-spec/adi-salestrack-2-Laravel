<?php

namespace App\Policies;

use App\Models\Activity;
use App\Models\User;
use App\Support\RoleChecks;

class ActivityPolicy
{
    use RoleChecks;

    /** Sales mengelola miliknya, Manager Sales hanya melihat, Admin tidak punya akses. */
    public function viewAny(User $user): bool
    {
        return $this->isSales($user) || $this->isManager($user);
    }

    public function view(User $user, Activity $activity): bool
    {
        return $this->isManager($user) || $this->owns($user, $activity);
    }

    public function create(User $user): bool
    {
        return $this->isSales($user);
    }

    public function update(User $user, Activity $activity): bool
    {
        return $this->owns($user, $activity);
    }

    public function delete(User $user, Activity $activity): bool
    {
        return $this->owns($user, $activity);
    }

    private function owns(User $user, Activity $activity): bool
    {
        return $this->isSales($user) && $activity->user_id === $user->id;
    }
}
