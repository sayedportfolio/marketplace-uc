<?php

namespace App\Http\Controllers\API\EProvider;

use App\Http\Controllers\Controller;
use App\Services\ProviderOnboardingService;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Class ProviderOnboardingController
 * ✅ SOLID COMPLIANT IMPLEMENTATION
 */
class ProviderOnboardingController extends Controller
{
    /** @var ProviderOnboardingService */
    private $providerOnboardingService;

    public function __construct(ProviderOnboardingService $providerOnboardingService)
    {
        $this->providerOnboardingService = $providerOnboardingService;
    }

    public function getSkillDetails(int $skillId): JsonResponse
    {
        try {
            $data = $this->providerOnboardingService->getSkillDetails($skillId);
            Log::info('Skill details retrieved', ['user_id' => auth()->id(), 'skill_id' => $skillId]);
        } catch (ModelNotFoundException $e) {
            return $this->sendError('The requested resource was not found.', 404);
        } catch (Exception $e) {
            return $this->sendError('Skill details could not be retrieved. Please try again.', 400);
        }
        return $this->sendResponse($data, 'Skill details retrieved successfully');
    }

    public function getAvailableCities(Request $request): JsonResponse
    {
        try {
            $cities = $this->providerOnboardingService->getAvailableCities();
            Log::info('Available cities retrieved', ['user_id' => auth()->id(), 'count' => count($cities)]);
        } catch (Exception $e) {
            return $this->sendError('Available locations could not be retrieved. Please try again.', 400);
        }
        return $this->sendResponse($cities, 'Cities retrieved successfully');
    }

    public function submitCity(Request $request): JsonResponse
    {
        try {
            $request->validate(['workLocationId' => 'required|integer|exists:cities,id']);
            $averageEarning = $this->providerOnboardingService->submitCity($request->input('workLocationId'));
            Log::info('City submitted for provider', ['user_id' => auth()->id()]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return $this->sendError($e->errors(), 422);
        } catch (ModelNotFoundException $e) {
            return $this->sendError('Provider profile not found.', 400);
        } catch (Exception $e) {
            return $this->sendError('Failed to submit city', 400);
        }
        return $this->sendResponse(['averageEarningAmount' => $averageEarning], 'City submitted successfully');
    }

    /**
     * Get pincodes for a specific city (for work area selection)
     * GET /api/provider/cities/{cityId}/pincodes
     * Only returns pincodes if the city matches the provider's selected work location.
     */
    public function getCityPincodes(int $cityId): JsonResponse
    {
        try {
            $pincodes = $this->providerOnboardingService->getPincodesByCity($cityId, auth()->user());
            Log::info('City pincodes retrieved', ['user_id' => auth()->id(), 'city_id' => $cityId]);
        } catch (ModelNotFoundException $e) {
            return $this->sendError('City not found.', 404);
        } catch (\Illuminate\Auth\Access\AuthorizationException $e) {
            return $this->sendError('You can only view pincodes for your selected work location.', 403);
        } catch (Exception $e) {
            return $this->sendError('Could not retrieve pincodes. Please try again.', 400);
        }
        return $this->sendResponse($pincodes, 'Pincodes retrieved successfully');
    }

    public function getAvailableServices(Request $request): JsonResponse
    {
        try {
            $services = $this->providerOnboardingService->getAvailableServices();
            Log::info('Available skills retrieved', ['user_id' => auth()->id(), 'count' => count($services)]);
        } catch (Exception $e) {
            return $this->sendError('Available skills could not be retrieved. Please try again.', 400);
        }
        return $this->sendResponse($services, 'Available skills retrieved successfully');
    }

    public function saveSelectedServices(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'selected_skills'                  => 'required|array|min:1',
                'selected_skills.*.skill_id'       => 'required|integer|exists:e_services,id',
                'selected_skills.*.hourly_rate'    => 'required|numeric|min:0',
            ]);
            $this->providerOnboardingService->saveSelectedServices($validated['selected_skills']);
            Log::info('Skills saved for provider', ['user_id' => auth()->id()]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return $this->sendError($e->errors(), 422);
        } catch (ModelNotFoundException $e) {
            return $this->sendError('One or more selected skills were not found.', 400);
        } catch (Exception $e) {
            return $this->sendError('Failed to save skills', 400);
        }
        return $this->sendResponse(null, 'Skills saved successfully');
    }
}

