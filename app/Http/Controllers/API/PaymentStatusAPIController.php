<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Services\PaymentMethodService;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Class PaymentStatusAPIController
 * ✅ SOLID COMPLIANT IMPLEMENTATION
 */
class PaymentStatusAPIController extends Controller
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
            $paymentStatuses = $this->paymentMethodService->getAllStatuses($request);
        } catch (Exception $e) {
            return $this->sendException($e);
        }
        return $this->sendResponse($paymentStatuses->toArray(), 'Payment Statuses retrieved successfully');
    }

    public function show($id): JsonResponse
    {
        try {
            $paymentStatus = $this->paymentMethodService->findStatusById((int) $id);
        } catch (ModelNotFoundException $e) {
            return $this->sendException($e);
        }
        return $this->sendResponse($paymentStatus->toArray(), 'Payment Status retrieved successfully');
    }
}
