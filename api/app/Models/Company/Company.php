<?php

namespace App\Models\Company;

use App\Models\Collection\CollectionPoint;
use App\Models\User;
use App\Models\WasteCategory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'document',
    'company_name',
    'responsible',
    'cep',
    'neighborhood',
    'address',
    'contact_email',
])]
class Company extends Model
{
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->withTimestamps();
    }

    // Categorias personalizadas criadas por esta empresa (waste_categories.company_id)
    public function customWasteCategories(): HasMany
    {
        return $this->hasMany(WasteCategory::class);
    }

    public function cities(): HasMany
    {
        return $this->hasMany(CompanyCity::class);
    }

    // Categorias que a empresa aceita, inclusive as do seeder
    public function wasteCategories(): HasMany
    {
        return $this->hasMany(CompanyWasteCategory::class);
    }

    public function collectionPoints(): HasMany
    {
        return $this->hasMany(CollectionPoint::class, 'responsible_operator_id', 'id')
            ->where('responsible_operator_type', 'company');
    }

    public function openingHours(): HasMany
    {
        return $this->hasMany(CompanyOpeningHour::class);
    }
}
