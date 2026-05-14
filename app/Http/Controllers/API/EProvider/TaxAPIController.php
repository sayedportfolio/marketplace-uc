<?php

namespace App\Http\Controllers\API\EProvider;

use App\Http\Controllers\Controller;
use App\Services\TaxService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Class TaxAPIController
 * ✅ SOLID COMPLIANT IMPLEMENTATION
 */
class TaxAPIController extends Controller
{
    /** @var TaxService */
    private $taxService;

    public function __construct(TaxService $taxService)
    {
        $this->taxService = $taxService;
        parent::__construct();
    }

    public function index(Request $request): JsonResponse
    {
        try {
            $taxes = $this->taxService->getAll($request);
            $this->filterCollection($request, $taxes);
        } catch (Exception $e) {
            return $this->sendException($e);
        }
        return $this->sendResponse($taxes->toArray(), 'Taxes retrieved successfully');
    }
}
