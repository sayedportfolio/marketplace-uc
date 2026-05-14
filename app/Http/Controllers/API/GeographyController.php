<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\City;
use App\Models\District;
use App\Models\State;
use Illuminate\Http\JsonResponse;

/**
 * GeographyController - Geography Master API
 * ✅ SOLID COMPLIANT IMPLEMENTATION
 */
class GeographyController extends Controller
{
    public function getStates(): JsonResponse
    {
        $states = State::active()->orderBy('name')->get(['id', 'name', 'code']);
        return $this->sendResponse($states, 'States retrieved successfully');
    }

    public function getDistricts(int $stateId): JsonResponse
    {
        $districts = District::where('state_id', $stateId)->active()->orderBy('name')->get(['id', 'state_id', 'name']);
        return $this->sendResponse($districts, 'Districts retrieved successfully');
    }

    public function getCities(int $districtId): JsonResponse
    {
        $cities = City::where('district_id', $districtId)->active()->orderBy('name')->get(['id', 'district_id', 'name']);
        return $this->sendResponse($cities, 'Cities retrieved successfully');
    }

    public function getAllCities(): JsonResponse
    {
        $cities = City::with(['district.state'])->active()->orderBy('name')->get()
            ->map(fn($city) => [
                'id'        => $city->id,
                'name'      => $city->name,
                'district'  => $city->district->name,
                'state'     => $city->district->state->name,
                'full_name' => "{$city->name}, {$city->district->name}, {$city->district->state->name}",
            ]);
        return $this->sendResponse($cities, 'Cities retrieved successfully');
    }
}
