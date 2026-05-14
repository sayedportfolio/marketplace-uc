<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Services\EProviderPayoutService;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Class EProviderPayoutAPIController
 * ✅ SOLID COMPLIANT IMPLEMENTATION
 */
class EProviderPayoutAPIController extends Controller
{
    /** @var EProviderPayoutService */
    private $eProviderPayoutService;

    public function __construct(EProviderPayoutService $eProviderPayoutService)
    {
        $this->eProviderPayoutService = $eProviderPayoutService;
    }

    public function index(Request $request): JsonResponse
    {
        try {
            $eProviderPayouts = $this->eProviderPayoutService->getAll($request);
        } catch (Exception $e) {
            return $this->sendException($e);
        }
        return $this->sendResponse($eProviderPayouts->toArray(), 'E Provider Payouts retrieved successfully');
    }

    public function show($id): JsonResponse
    {
        try {
            $eProviderPayout = $this->eProviderPayoutService->findById((int) $id);
        } catch (ModelNotFoundException $e) {
            return $this->sendException($e);
        }
        return $this->sendResponse($eProviderPayout->toArray(), 'E Provider Payout retrieved successfully');
    }
}
