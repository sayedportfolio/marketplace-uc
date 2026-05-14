<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\City;
use App\Models\District;
use App\Models\State;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Class GeographyAPIController
 * ✅ SOLID COMPLIANT IMPLEMENTATION
 */
class GeographyAPIController extends Controller
{
    public function getStates(): JsonResponse
    {
        $states = State::active()->orderBy('name')->get(['id', 'name', 'code']);
        return $this->sendResponse($states, 'States retrieved successfully');
    }

    public function getDistricts($stateId): JsonResponse
    {
        $districts = District::where('state_id', $stateId)->active()->orderBy('name')->get(['id', 'name', 'state_id']);
        return $this->sendResponse($districts, 'Districts retrieved successfully');
    }

    public function getAllDistricts($stateId): JsonResponse
    {
        $districts = District::where('state_id', $stateId)->orderBy('name')->get(['id', 'name', 'state_id', 'is_active']);
        return $this->sendResponse($districts, 'Districts retrieved successfully');
    }

    public function getCities($districtId): JsonResponse
    {
        $cities = City::where('district_id', $districtId)->active()->orderBy('name')->get(['id', 'name', 'district_id']);
        return $this->sendResponse($cities, 'Cities retrieved successfully');
    }

    public function getAll(): JsonResponse
    {
        $states = State::active()
            ->with(['districts' => function ($query) {
                $query->active()->with(['cities' => fn($q) => $q->active()]);
            }])
            ->orderBy('name')
            ->get();
        return $this->sendResponse($states, 'Geography data retrieved successfully');
    }

    public function searchCities(Request $request): JsonResponse
    {
        $search = $request->input('q', '');
        $cities = City::active()
            ->with(['district.state'])
            ->where('name', 'like', "%{$search}%")
            ->orderBy('name')
            ->limit(20)
            ->get()
            ->map(fn($city) => [
                'id'        => $city->id,
                'name'      => $city->name,
                'district'  => $city->district->name,
                'state'     => $city->district->state->name,
                'full_name' => $city->name . ', ' . $city->district->name . ', ' . $city->district->state->name,
            ]);
        return $this->sendResponse($cities, 'Cities retrieved successfully');
    }
}
