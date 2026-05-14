<?php
/*
 * File name: PaymentAPIController.php
 * Last modified: 2026.04.04
 * Author: Nexsy Tech - https://nexsy.tech
 * Copyright (c) 2026
 */

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Services\PaymentService;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Class PaymentAPIController
 * @package App\Http\Controllers\API
 *
 * ✅ SOLID COMPLIANT IMPLEMENTATION
 */
class PaymentAPIController extends Controller
{
    /** @var PaymentService */
    private $paymentService;

    public function __construct(PaymentService $paymentService)
    {
        $this->paymentService = $paymentService;
    }

    /**
     * Display a listing of the Payment.
     * GET|HEAD /payments
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $payments = $this->paymentService->getAll($request);
        } catch (Exception $e) {
            return $this->sendException($e);
        }
        return $this->sendResponse($payments->toArray(), 'Payments retrieved successfully');
    }

    /**
     * Process cash payment for a booking.
     */
    public function cash(Request $request): JsonResponse
    {
        try {
            $payment = $this->paymentService->processCashPayment((int) $request->input('id'));
        } catch (ModelNotFoundException $e) {
            return $this->sendError(__('lang.not_found', ['operator' => __('lang.payment')]));
        } catch (Exception $e) {
            return $this->sendError(__('lang.not_found', ['operator' => __('lang.payment')]));
        }
        return $this->sendResponse($payment->toArray(), __('lang.saved_successfully', ['operator' => __('lang.payment')]));
    }

    /**
     * Process wallet payment for a booking.
     */
    public function wallets(string $walletId, Request $request): JsonResponse
    {
        try {
            $payment = $this->paymentService->processWalletPayment($walletId, (int) $request->input('id'));
        } catch (ModelNotFoundException $e) {
            return $this->sendError(__('lang.not_found', ['operator' => __('lang.payment')]));
        } catch (Exception $e) {
            return $this->sendException($e);
        }
        return $this->sendResponse($payment->toArray(), __('lang.saved_successfully', ['operator' => __('lang.payment')]));
    }

    /**
     * Update the specified Payment in storage.
     */
    public function update(int $id, Request $request): JsonResponse
    {
        try {
            $payment = $this->paymentService->updatePayment($id, $request->except('amount', 'payment_method_id', 'id'));
        } catch (ModelNotFoundException $e) {
            return $this->sendError(__('lang.not_found', ['operator' => __('lang.payment')]));
        } catch (Exception $e) {
            return $this->sendException($e);
        }
        return $this->sendResponse($payment->toArray(), __('lang.saved_successfully', ['operator' => __('lang.booking')]));
    }

    /**
     * Get payments grouped by month.
     */
    public function byMonth(): JsonResponse
    {
        $data = $this->paymentService->getByMonth();
        return $this->sendResponse($data, 'Payment retrieved successfully');
    }
}
