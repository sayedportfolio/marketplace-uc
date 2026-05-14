<?php
/*
 * File name: WalletTransactionAPIController.php
 * Last modified: 2026.04.04
 * Author: Nexsy Tech - https://nexsy.tech
 * Copyright (c) 2026
 */

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Services\WalletTransactionService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Class WalletTransactionAPIController
 * @package App\Http\Controllers\API
 *
 * ✅ SOLID COMPLIANT IMPLEMENTATION
 */
class WalletTransactionAPIController extends Controller
{
    /** @var WalletTransactionService */
    private $walletTransactionService;

    public function __construct(WalletTransactionService $walletTransactionService)
    {
        $this->walletTransactionService = $walletTransactionService;
    }

    /**
     * Display a listing of the WalletTransaction.
     * GET|HEAD /walletTransactions
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $walletTransactions = $this->walletTransactionService->getUserTransactions($request);
        } catch (Exception $e) {
            return $this->sendException($e);
        }
        return $this->sendResponse($walletTransactions->toArray(), 'Wallet Transactions retrieved successfully');
    }
}
