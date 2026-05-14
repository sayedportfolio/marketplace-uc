<?php
/*
 * File name: WalletAPIController.php
 * Last modified: 2026.04.04
 * Author: Nexsy Tech - https://nexsy.tech
 * Copyright (c) 2026
 */

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Wallet;
use App\Services\WalletService;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Class WalletAPIController
 * @package App\Http\Controllers\API
 *
 * ✅ SOLID COMPLIANT IMPLEMENTATION
 */
class WalletAPIController extends Controller
{
    /** @var WalletService */
    private $walletService;

    public function __construct(WalletService $walletService)
    {
        $this->walletService = $walletService;
    }

    /**
     * Display a listing of the Wallet.
     * GET|HEAD /wallets
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $wallets = $this->walletService->getUserWallets($request);
        } catch (Exception $e) {
            return $this->sendException($e);
        }
        return $this->sendResponse($wallets->toArray(), 'Wallets retrieved successfully');
    }

    /**
     * Store a newly created Wallet in storage.
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $this->validate($request, ['name' => Wallet::$rules['name']]);
            $wallet = $this->walletService->createWallet($request->get('name'));
        } catch (ValidationException $e) {
            return $this->sendException($e);
        } catch (Exception $e) {
            return $this->sendException($e);
        }
        return $this->sendResponse($wallet->toArray(), __('lang.saved_successfully', ['operator' => __('lang.wallet')]));
    }

    /**
     * Update the specified Wallet in storage.
     */
    public function update($id, Request $request): JsonResponse
    {
        try {
            $this->validate($request, ['name' => Wallet::$rules['name']]);
            $wallet = $this->walletService->updateWallet((int) $id, $request->get('name'));
        } catch (ModelNotFoundException $e) {
            return $this->sendException($e);
        } catch (ValidationException $e) {
            return $this->sendException($e);
        } catch (Exception $e) {
            return $this->sendException($e);
        }
        return $this->sendResponse($wallet->toArray(), __('lang.saved_successfully', ['operator' => __('lang.wallet')]));
    }

    /**
     * Remove the specified Wallet from storage.
     */
    public function destroy($id): JsonResponse
    {
        try {
            $this->walletService->deleteWallet((int) $id);
        } catch (ModelNotFoundException $e) {
            return $this->sendException($e);
        } catch (Exception $e) {
            return $this->sendException($e);
        }
        return $this->sendResponse(true, __('lang.deleted_successfully', ['operator' => __('lang.wallet')]));
    }
}
