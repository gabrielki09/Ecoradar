<?php

namespace App\Models\Company;

use App\Enum\CompanyUsers\RoleUser;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'user_id',
    'company_id',
    'role'
])]
class CompanyUser extends Model
{
    protected $casts = [
        'role' => RoleUser::class
    ];

    public function cities(): HasMany

    {
        return $this->hasMany(CompanyCity::class, 'company_id', 'company_id');
    }
}
