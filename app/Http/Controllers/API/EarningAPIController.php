<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Services\EarningService;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Class EarningAPIController
 * ✅ SOLID COMPLIANT IMPLEMENTATION
 */
class EarningAPIController extends Controller
{
    /** @var EarningService */
    private $earningService;

    public function __construct(EarningService $earningService)
    {
        $this->earningService = $earningService;
    }

    public function index(Request $request): JsonResponse
    {
        try {
            $earnings = $this->earningService->getAll($request);
        } catch (Exception $e) {
            return $this->sendException($e);
        }
        return $this->sendResponse($earnings->toArray(), 'Earnings retrieved successfully');
    }

    public function show($id): JsonResponse
    {
        try {
            $earning = $this->earningService->findById((int) $id);
        } catch (ModelNotFoundException $e) {
            return $this->sendException($e);
        }
        return $this->sendResponse($earning->toArray(), 'Earning retrieved successfully');
    }
}
