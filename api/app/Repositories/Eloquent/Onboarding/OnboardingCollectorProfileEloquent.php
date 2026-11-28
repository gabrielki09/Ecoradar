<?php

namespace App\Repositories\Eloquent\Onboarding;

use App\Models\Collector\CollectorProfile;
use App\Repositories\Eloquent\BaseEloquent;
use App\Repositories\Interface\Onboarding\OnboardingCollectorProfileInterface;

class OnboardingCollectorProfileEloquent extends BaseEloquent implements OnboardingCollectorProfileInterface
{
    protected array $allowedRelationships = [
        'cities',
        'wasteCategories',
        'openingHours'
    ];

    protected function modelClass(): string
    {
        return CollectorProfile::class;
    }
}
