<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\EService;
use App\Services\PriceCalculationService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Class PriceCalculationAPIController
 * ✅ SOLID COMPLIANT IMPLEMENTATION
 */
class PriceCalculationAPIController extends Controller
{
    /** @var PriceCalculationService */
    private $priceCalculationService;

    public function __construct(PriceCalculationService $priceCalculationService)
    {
        $this->priceCalculationService = $priceCalculationService;
    }

    public function calculatePrice(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'service_id'     => 'required|integer|exists:e_services,id',
                'wizard_answers' => 'required|array',
            ]);

            $service = EService::findOrFail($validated['service_id']);

            if (!$service->available) {
                return $this->sendError('Service is not available', 400);
            }

            $calculation = $this->priceCalculationService->calculateEstimatedPrice($service, $validated['wizard_answers']);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return $this->sendError($e->errors(), 422);
        } catch (Exception $e) {
            return $this->sendException($e, 500);
        }

        return $this->sendResponse($calculation, 'Price calculated successfully');
    }

    public function getPriceBreakdown(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'service_id'     => 'required|integer|exists:e_services,id',
                'wizard_answers' => 'required|array',
            ]);

            $service = EService::findOrFail($validated['service_id']);
            $breakdown = $this->priceCalculationService->getPriceBreakdown($service, $validated['wizard_answers']);
        } catch (Exception $e) {
            return $this->sendException($e, 500);
        }

        return $this->sendResponse($breakdown, 'Price breakdown retrieved successfully');
    }
}
