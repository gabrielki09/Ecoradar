<?php

namespace App\Repositories\Eloquent\Company;

use App\Models\Company\CompanyOpeningHour;
use App\Repositories\Eloquent\BaseEloquent;
use App\Repositories\Interface\Company\CompanyOpeningHourInterface;

class CompanyOpeningHourEloquent extends BaseEloquent implements CompanyOpeningHourInterface
{
    protected function modelClass(): string
    {
        return CompanyOpeningHour::class;
    }
}
