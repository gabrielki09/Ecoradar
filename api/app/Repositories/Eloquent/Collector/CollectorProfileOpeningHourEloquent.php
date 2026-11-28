<?php

namespace App\Repositories\Eloquent\Collector;

use App\Models\Collector\CollectorProfileOpeningHour;
use App\Repositories\Eloquent\BaseEloquent;
use App\Repositories\Interface\Collector\CollectorProfileOpeningHourInterface;

class CollectorProfileOpeningHourEloquent extends BaseEloquent implements CollectorProfileOpeningHourInterface
{
    protected function modelClass(): string
    {
        return CollectorProfileOpeningHour::class;
    }
}
