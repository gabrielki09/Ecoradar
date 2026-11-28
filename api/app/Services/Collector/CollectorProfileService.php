<?php

namespace App\Services\Collector;

use App\Models\Collector\CollectorProfile;
use App\Models\User;
use App\Repositories\Eloquent\Collector\CollectorProfileCityEloquent;
use App\Repositories\Interface\Collector\CollectorProfileWasteCategoryInterface;
use App\Repositories\Interface\Onboarding\OnboardingCollectorProfileInterface;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

class CollectorProfileService
{
    public function __construct(
        protected OnboardingCollectorProfileInterface $collectorProfileRepository,
        protected CollectorProfileWasteCategoryInterface $collectorProfileWasteCategoryRepository,
        protected CollectorProfileCityEloquent $collectorProfileCityRepository
    ){}

    public function show(int $id)
    {
        return $this->collectorProfileRepository->findBy(
            parameters: [
                'user_id' => $id
            ],
            relationships: ['cities', 'wasteCategories', 'openingHours']
        );
    }

    public function update(array $data, int $collectorProfileId)
    {
        return DB::transaction(function() use ($data, $collectorProfileId) {

            /** @var \App\Models\Collector\CollectorProfile $ */
            $lockedCollectorProfile = $this->collectorProfileRepository->findByUpdate($collectorProfileId);

            if (isset($data['cities']))
            {
                foreach ($data['cities'] as $city) {
                    $cityId = $city['city_id'];

                    if ($city['delete'] ?? false)
                    {
                        $lockedCollectorProfile->cities()
                            ->where('city_id', $cityId)
                            ->delete();

                        continue;
                    }

                    $link = $lockedCollectorProfile->cities()
                        ->withTrashed()
                        ->firstOrCreate(['city_id' => $cityId]);

                    if ($link->trashed()) $link->restore();
                }
            }

            if (isset($data['waste_categories']))
            {
                foreach ($data['waste_categories'] as $wasteCategory) {
                    $wasteCategoryId = $wasteCategory['waste_category_id'];

                    if ($wasteCategory['delete'] ?? false)
                    {
                        $lockedCollectorProfile->wasteCategories()
                            ->where('waste_category_id', $wasteCategoryId)
                            ->delete();

                        continue;
                    }

                    $link = $lockedCollectorProfile->wasteCategories()
                        ->withTrashed()
                        ->firstOrCreate(['waste_category_id' => $wasteCategoryId]);

                    if ($link->trashed()) $link->restore();
                }
            }

            foreach ($data['opening_hours'] ?? [] as $openingHour) {
                if ($openingHour['delete'] ?? false)
                {
                    $lockedCollectorProfile->openingHours()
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
                        $lockedCollectorProfile->openingHours()
                            ->create([
                                'opening_day' => $openingHour['opening_day'],
                                ...$hours
                            ]);

                        continue;
                    }

                    $link = $lockedCollectorProfile->openingHours()
                        ->withTrashed()
                        ->findOrFail($openingHour['opening_day_id']);

                    $link->fill($hours);

                    $link->trashed()
                        ? $link->restore()
                        : $link->save();
                }
            }

            if (array_key_exists('service_description', $data)) $lockedCollectorProfile->service_description = $data['service_description'];

            return $lockedCollectorProfile->refresh()->load(['cities', 'wasteCategories', 'openingHours']);
        });
    }

    public function store(User $user, array $data): CollectorProfile
    {
        return DB::transaction(function() use ($user, $data) {
            $collectorProfile = $this->collectorProfileRepository->findBy(
                parameters: [
                    'user_id' => $user->id
                ]
            );

            if (!$collectorProfile) throw new ModelNotFoundException('Requisição não localizada.');

            foreach ($data['cities'] as $cityId) {
                $this->collectorProfileCityRepository->create([
                    'collector_profile_id' => $collectorProfile->id,
                    'city_id' => $cityId
                ]);
            }

            foreach ($data['waste_category'] as $wasteCategory) {
                $this->collectorProfileWasteCategoryRepository->create([
                    'collector_profile_id' => $collectorProfile->id,
                    'waste_category_id' => $wasteCategory
                ]);
            }

            return $collectorProfile;
        });
    }
}
