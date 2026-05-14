<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Services\PaymentMethodService;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Class PaymentMethodAPIController
 * ✅ SOLID COMPLIANT IMPLEMENTATION
 */
class PaymentMethodAPIController extends Controller
{
    /** @var PaymentMethodService */
    private $paymentMethodService;

    public function __construct(PaymentMethodService $paymentMethodService)
    {
        $this->paymentMethodService = $paymentMethodService;
    }

    public function index(Request $request): JsonResponse
    {
        try {
            $paymentMethods = $this->paymentMethodService->getAllMethods($request);
        } catch (Exception $e) {
            return $this->sendException($e);
        }
        return $this->sendResponse($paymentMethods->toArray(), 'Payment Methods retrieved successfully');
    }

    public function show($id): JsonResponse
    {
        try {
            $paymentMethod = $this->paymentMethodService->findMethodById((int) $id);
        } catch (ModelNotFoundException $e) {
            return $this->sendException($e);
        }
        return $this->sendResponse($paymentMethod->toArray(), 'Payment Method retrieved successfully');
    }
}
