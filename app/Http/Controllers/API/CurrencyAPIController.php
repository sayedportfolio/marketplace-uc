<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Services\CurrencyService;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Class CurrencyAPIController
 * ✅ SOLID COMPLIANT IMPLEMENTATION
 */
class CurrencyAPIController extends Controller
{
    /** @var CurrencyService */
    private $currencyService;

    public function __construct(CurrencyService $currencyService)
    {
        parent::__construct();
        $this->currencyService = $currencyService;
    }

    public function index(Request $request): JsonResponse
    {
        try {
            $currencies = $this->currencyService->getAll($request);
        } catch (Exception $e) {
            return $this->sendException($e);
        }
        return $this->sendResponse($currencies->toArray(), 'Currencies retrieved successfully');
    }

    public function show($id): JsonResponse
    {
        try {
            $currency = $this->currencyService->findById((int) $id);
        } catch (ModelNotFoundException $e) {
            return $this->sendException($e);
        }
        return $this->sendResponse($currency->toArray(), 'Currency retrieved successfully');
    }

    public function store(Request $request): JsonResponse
    {
        try {
            $currency = $this->currencyService->create($request->all(), $request);
        } catch (Exception $e) {
            return $this->sendException($e);
        }
        return $this->sendResponse($currency->toArray(), __('lang.saved_successfully', ['operator' => __('lang.currency')]));
    }

    public function update($id, Request $request): JsonResponse
    {
        try {
            $currency = $this->currencyService->update((int) $id, $request->all(), $request);
        } catch (ModelNotFoundException $e) {
            return $this->sendException($e);
        } catch (Exception $e) {
            return $this->sendException($e);
        }
        return $this->sendResponse($currency->toArray(), __('lang.updated_successfully', ['operator' => __('lang.currency')]));
    }

    public function destroy($id): JsonResponse
    {
        try {
            $currency = $this->currencyService->delete((int) $id);
        } catch (ModelNotFoundException $e) {
            return $this->sendException($e);
        }
        return $this->sendResponse($currency, __('lang.deleted_successfully', ['operator' => __('lang.currency')]));
    }
}
