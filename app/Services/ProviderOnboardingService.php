<?php

namespace App\Services;

use App\Models\City;
use App\Models\EProvider;
use App\Models\EService;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Log;

class ProviderOnboardingService
{
    /**
     * Get skill details by ID
     * @throws ModelNotFoundException
     */
    public function getSkillDetails(int $skillId): array
    {
        $service = EService::find($skillId);

        if (!$service) {
            throw new ModelNotFoundException('Skill not found');
        }

        $category = $service->categories->first();

        return [
            'skill_id' => $service->id,
            'skill_name' => $service->name,
            'description' => $service->description,
            'category' => $category ? $category->name : 'Uncategorized',
            'default_price' => $service->price,
            'price_unit' => $service->price_unit,
            'available' => $service->available,
            'enable_booking' => $service->enable_booking,
        ];
    }

    /**
     * Get available cities
     */
    public function getAvailableCities(): array
    {
        return City::select('id as cityId', 'name as city', 'district_id')
            ->with('district:id,name,state_id')
            ->with('district.state:id,name')
            ->where('is_active', true)
            ->get()
            ->map(fn($city) => [
                'cityId' => $city->cityId,
                'city'   => $city->city,
                'state'  => $city->district->name ?? 'N/A',
                'country' => 'New Zealand',
                'zipCode' => '',
            ])
            ->toArray();
    }

    /**
     * Submit work location for vendor
     * @throws ModelNotFoundException|Exception
     */
    public function submitCity(int $cityId): int
    {
        $user = auth()->user();
        $provider = $user->eProviders()->first();

        if (!$provider) {
            throw new ModelNotFoundException('Provider profile not found');
        }

        $provider->cities()->sync([$cityId]);

        // Mark step 1 (set_work_area) as complete
        $this->markStepComplete($provider, 'set_work_area');

        return 2500; // average earning placeholder
    }

    /**
     * Get available services
     */
    public function getAvailableServices(): array
    {
        return EService::where('available', true)
            ->where('enable_booking', true)
            ->with(['categories.media', 'media'])
            ->get()
            ->map(function ($service) {
                $category = $service->categories->first();
                return [
                    'skill_id'       => $service->id,
                    'skill_name'     => $service->name,
                    'category'       => $category ? $category->name : 'Uncategorized',
                    'category_image' => $category ? $category->getFirstMediaUrl('image', 'thumb') : '',
                    'image'          => $service->getFirstMediaUrl('default', 'thumb') ?: $service->getFirstMediaUrl('image', 'thumb'),
                    'details'        => $service,
                ];
            })
            ->toArray();
    }

    /**
     * Save selected services for vendor
     * @throws ModelNotFoundException|Exception
     */
    public function saveSelectedServices(array $selectedSkills): void
    {
        $user = auth()->user();
        $provider = $user->eProviders()->first();

        if (!$provider) {
            throw new ModelNotFoundException('Provider profile not found');
        }

        $skillIds = array_column($selectedSkills, 'skill_id');
        $existingServices = EService::whereIn('id', $skillIds)->pluck('id')->toArray();

        if (count($existingServices) !== count($skillIds)) {
            throw new Exception('One or more skills do not exist');
        }

        foreach ($selectedSkills as $skill) {
            $service = EService::find($skill['skill_id']);
            if ($service) {
                if ($service->e_provider_id !== $provider->id) {
                    EService::create([
                        'name' => $service->name,
                        'description' => $service->description,
                        'price' => $skill['hourly_rate'],
                        'price_unit' => 'hourly',
                        'available' => true,
                        'enable_booking' => true,
                        'featured' => false,
                        'e_provider_id' => $provider->id,
                    ]);
                } else {
                    $service->update(['price' => $skill['hourly_rate'], 'price_unit' => 'hourly']);
                }
            }
        }

        // Mark step 2 (name_your_price) as complete
        $this->markStepComplete($provider, 'name_your_price');
    }

    /**
     * Get pincodes mapped to a specific city.
     * Validates that the city matches the provider's selected work location.
     * @throws ModelNotFoundException|\Illuminate\Auth\Access\AuthorizationException
     */
    public function getPincodesByCity(int $cityId, $user = null): array
    {
        $city = City::find($cityId);
        if (!$city) {
            throw new ModelNotFoundException('City not found');
        }

        // If user provided, verify the city matches their selected work location
        if ($user) {
            $provider = $user->eProviders()->first();
            if ($provider) {
                $selectedCityIds = $provider->cities()->pluck('cities.id')->toArray();
                if (!empty($selectedCityIds) && !in_array($cityId, $selectedCityIds)) {
                    throw new \Illuminate\Auth\Access\AuthorizationException(
                        'City does not match selected work location'
                    );
                }
            }
        }

        return \App\Models\Pincode::where('city_id', $cityId)
            ->where('is_active', true)
            ->get()
            ->map(fn($p) => [
                'id'        => $p->id,
                'pincode'   => $p->pincode,
                'area_name' => $p->area_name ?? null,
            ])
            ->toArray();
    }

    /**
     * Mark an onboarding step as complete by key
     */
    private function markStepComplete(EProvider $provider, string $stepKey): void
    {
        $completedSteps = $provider->onboarding_completed_steps ?? [];

        if (!in_array($stepKey, $completedSteps)) {
            $completedSteps[] = $stepKey;
        }

        $provider->update(['onboarding_completed_steps' => $completedSteps]);
    }
}
