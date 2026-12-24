<?php

namespace App\Policies;

use App\Models\ForecastRecommendation;
use App\Models\User;
use App\Support\RoleChecks;

class ForecastRecommendationPolicy
{
    use RoleChecks;

    public function viewAny(User $user): bool
    {
        return $this->isManager($user);
    }

    public function view(User $user, ForecastRecommendation $recommendation): bool
    {
        return $this->isManager($user);
    }
}
