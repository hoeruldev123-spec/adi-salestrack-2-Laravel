<?php

namespace App\Policies;

use App\Models\Opportunity;
use App\Models\User;
use App\Support\RoleChecks;

class OpportunityPolicy
{
    use RoleChecks;

    /** Sales mengelola miliknya, Manager Sales hanya melihat, Admin tidak punya akses. */
    public function viewAny(User $user): bool
    {
        return $this->isSales($user) || $this->isManager($user);
    }

    public function view(User $user, Opportunity $opportunity): bool
    {
        return $this->isManager($user) || $this->owns($user, $opportunity);
    }

    public function create(User $user): bool
    {
        return $this->isSales($user);
    }

    public function update(User $user, Opportunity $opportunity): bool
    {
        return $this->owns($user, $opportunity);
    }

    public function delete(User $user, Opportunity $opportunity): bool
    {
        return $this->owns($user, $opportunity);
    }

    private function owns(User $user, Opportunity $opportunity): bool
    {
        return $this->isSales($user) && $opportunity->user_id === $user->id;
    }
}
