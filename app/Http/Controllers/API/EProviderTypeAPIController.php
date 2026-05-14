<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Services\EProviderTypeService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Class EProviderTypeAPIController
 * ✅ SOLID COMPLIANT IMPLEMENTATION
 */
class EProviderTypeAPIController extends Controller
{
    /** @var EProviderTypeService */
    private $eProviderTypeService;

    public function __construct(EProviderTypeService $eProviderTypeService)
    {
        $this->eProviderTypeService = $eProviderTypeService;
        parent::__construct();
    }

    public function index(Request $request): JsonResponse
    {
        try {
            $eProviderTypes = $this->eProviderTypeService->getAll($request);
            $this->filterCollection($request, $eProviderTypes);
        } catch (Exception $e) {
            return $this->sendException($e);
        }
        return $this->sendResponse($eProviderTypes->toArray(), 'E Provider Types retrieved successfully');
    }
}
