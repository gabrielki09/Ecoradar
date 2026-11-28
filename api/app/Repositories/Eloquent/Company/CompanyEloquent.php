<?php

namespace App\Repositories\Eloquent\Company;

use App\Models\Company\Company;
use App\Repositories\Eloquent\BaseEloquent;
use App\Repositories\Interface\Company\CompanyInterface;

class CompanyEloquent extends BaseEloquent implements CompanyInterface
{
    protected function modelClass(): string
    {
        return Company::class;
    }
}
