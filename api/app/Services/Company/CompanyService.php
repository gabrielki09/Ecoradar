<?php

namespace App\Services\Company;

use Illuminate\Support\Facades\DB;
use App\Models\Company\Company;
use App\Repositories\Interface\Company\CompanyInterface;
use Illuminate\Support\Facades\Log;

class CompanyService
{
    public function __construct(
        protected CompanyInterface $companyRepository,
    ){}

    public function update(array $data, Company $company)
    {
        return DB::transaction(function () use ($company, $data) {

            /** @var \App\Models\Company\Company $lockedCompany */
            $lockedCompany = $this->companyRepository->findByUpdate($company->id);

            Log::channel('single')->info('lockedCompany', ['lockedCompany' => $lockedCompany]);
            Log::channel('single')->info('data', ['d' => $data]);

            foreach ($data['cities'] ?? [] as $city) {
                $cityId = $city['city_id'];

                if ($city['delete'] ?? false)
                {
                    $lockedCompany->cities()
                        ->where('city_id', $cityId)
                        ->delete();

                    continue;
                }

                $link = $lockedCompany->cities()
                    ->withTrashed()
                    ->firstOrCreate(['city_id' => $cityId]);

                if ($link->trashed()) $link->restore();
            }

            foreach ($data['waste_categories'] ?? [] as $wasteCategory) {
                $wasteCategoryId = $wasteCategory['waste_category_id'];

                if ($wasteCategory['delete'] ?? false)
                {
                    $lockedCompany->wasteCategories()
                        ->where('waste_category_id', $wasteCategoryId)
                        ->delete();

                    continue;
                }

                $link = $lockedCompany->wasteCategories()
                    ->withTrashed()
                    ->firstOrCreate(['waste_category_id' => $wasteCategoryId]);

                if ($link->trashed()) $link->restore();
            }

            foreach ($data['opening_hours'] ?? [] as $openingHour) {
                if ($openingHour['delete'] ?? false)
                {
                    $lockedCompany->openingHours()
                        ->where('id', $openingHour['opening_day_id'])
                        ->delete();

                    continue;
                }

                if (!isset($openingHour['delete']) && !$openingHour['delete'])
                {
                    $hours = [
                        'scheduled_time_start' => $openingHour['scheduled_time_start'],
                        'scheduled_time_end' => $openingHour['scheduled_time_end'],
                    ];

                    if (!isset($openingHour['opening_day_id']))
                    {
                        $lockedCompany->openingHours()
                            ->create([
                                'opening_day' => $openingHour['opening_day'],
                                ...$hours
                            ]);

                        continue;
                    }

                    $link = $lockedCompany->openingHours()
                        ->withTrashed()
                        ->findOrFail($openingHour['opening_day_id']);

                    $link->fill($hours);

                    $link->trashed()
                        ? $link->restore()
                        : $link->save();
                }
            }

            return $lockedCompany->refresh()->load(['cities', 'wasteCategories', 'openingHours']);
        });
    }
}
