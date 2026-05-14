<?php
/*
 * File name: ProviderPincodeController.php
 * Last modified: 2026.02.25 at 10:00:00
 * Author: Nexsy Tech - https://nexsy.tech
 * Copyright (c) 2026
 */

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\EProvider;
use App\Models\Pincode;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ProviderPincodeController extends Controller
{
    /**
     * Update the service pincodes for a provider.
     * PUT /api/provider/service-pincodes
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function updateServicePincodes(Request $request): JsonResponse
    {
        try {
            $this->validate($request, [
                'pincodes'    => 'sometimes|array|max:50',
                'pincodes.*'  => 'integer|exists:pincodes,id',
                'pincode_ids'   => 'sometimes|array|max:50',
                'pincode_ids.*' => 'integer|exists:pincodes,id',
                'radius_km'   => 'sometimes|numeric|min:1|max:500',
            ]);

            // Get authenticated user
            $user = auth()->user();
            if (!$user) {
                return $this->sendError('User not authenticated', 401);
            }

            // Get provider associated with user
            $provider = EProvider::whereHas('users', function ($query) use ($user) {
                $query->where('user_id', $user->id);
            })->first();

            if (!$provider) {
                return $this->sendError('Provider profile not found', 404);
            }

            // Support radius-based work area (no pincodes required)
            $radiusKm = $request->input('radius_km');
            if ($radiusKm) {
                $provider->update(['availability_range' => $radiusKm * 1000]); // store in meters
            }

            // Support both 'pincodes' and 'pincode_ids' — optional
            $pincodeIds = $request->input('pincode_ids', $request->input('pincodes', []));

            if (!empty($pincodeIds)) {
                $validPincodes = Pincode::whereIn('id', $pincodeIds)
                    ->where('is_active', true)
                    ->pluck('id')
                    ->toArray();

                if (count($validPincodes) !== count($pincodeIds)) {
                    return $this->sendError('One or more selected pincodes are inactive or invalid', 422);
                }

                $provider->pincodes()->sync($pincodeIds);
            }

            // Mark set_work_area step as complete (radius or pincodes — either counts)
            $this->markStepComplete($provider, 5);

            $provider->load('pincodes');

            return $this->sendResponse([
                'provider_id'     => $provider->id,
                'onboarding_step' => $provider->onboarding_step,
                'completed_steps' => $provider->onboarding_completed_steps,
                'radius_km'       => $radiusKm,
                'pincodes'        => $provider->pincodes->map(function ($pincode) {
                    return [
                        'id'        => $pincode->id,
                        'pincode'   => $pincode->pincode,
                        'area_name' => $pincode->area_name,
                        'city'      => $pincode->city,
                        'district'  => $pincode->district,
                        'state'     => $pincode->state,
                    ];
                }),
            ], 'Work area updated successfully');

        } catch (ValidationException $e) {
            return $this->sendError($e->errors(), 422);
        } catch (Exception $e) {
            return $this->sendException($e, 500);
        }
    }

    /**
     * Get the current service pincodes for a provider.
     * GET /api/provider/service-pincodes
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function getServicePincodes(Request $request): JsonResponse
    {
        try {
            // Get authenticated user
            $user = auth()->user();
            if (!$user) {
                return $this->sendError('User not authenticated', 401);
            }

            // Get provider associated with user
            $provider = EProvider::whereHas('users', function ($query) use ($user) {
                $query->where('user_id', $user->id);
            })->first();

            if (!$provider) {
                return $this->sendError('Provider profile not found', 404);
            }

            // Load pincodes
            $provider->load('pincodes');

            return $this->sendResponse([
                'provider_id' => $provider->id,
                'pincodes' => $provider->pincodes->map(function ($pincode) {
                    return [
                        'id' => $pincode->id,
                        'pincode' => $pincode->pincode,
                        'area_name' => $pincode->area_name,
                        'city' => $pincode->city,
                        'district' => $pincode->district,
                        'state' => $pincode->state,
                    ];
                }),
            ], 'Service pincodes retrieved successfully');

        } catch (Exception $e) {
            return $this->sendException($e, 500);
        }
    }

    /**
     * Helper: Mark onboarding step as complete
     */
    private function markStepComplete(EProvider $provider, int $step)
    {
        $completedSteps = $provider->onboarding_completed_steps ?? [];
        
        if (!in_array($step, $completedSteps)) {
            $completedSteps[] = $step;
            sort($completedSteps);
        }

        $provider->update([
            'onboarding_step' => max($step, $provider->onboarding_step),
            'onboarding_completed_steps' => $completedSteps,
        ]);
    }
}
