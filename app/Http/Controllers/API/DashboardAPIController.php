<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Services\DashboardService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Class DashboardAPIController
 * ✅ SOLID COMPLIANT IMPLEMENTATION
 */
class DashboardAPIController extends Controller
{
    /** @var DashboardService */
    private $dashboardService;

    public function __construct(DashboardService $dashboardService)
    {
        parent::__construct();
        $this->dashboardService = $dashboardService;
    }

    public function provider(Request $request): JsonResponse
    {
        try {
            $statistics = $this->dashboardService->getProviderStatistics(auth()->id());
        } catch (Exception $e) {
            return $this->sendException($e);
        }
        return $this->sendResponse($statistics, 'Statistics retrieved successfully');
    }
}
