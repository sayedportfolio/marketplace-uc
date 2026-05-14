<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Services\CouponService;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Class CouponAPIController
 * ✅ SOLID COMPLIANT IMPLEMENTATION
 */
class CouponAPIController extends Controller
{
    /** @var CouponService */
    private $couponService;

    public function __construct(CouponService $couponService)
    {
        $this->couponService = $couponService;
    }

    public function index(Request $request): JsonResponse
    {
        try {
            $this->validate($request, ['code' => 'required']);
            $coupon = $this->couponService->findValidByCode($request);
        } catch (Exception $e) {
            return $this->sendException($e);
        }
        return $this->sendResponse($coupon, 'Coupons retrieved successfully');
    }

    public function show($id): JsonResponse
    {
        try {
            $coupon = $this->couponService->findById((int) $id);
        } catch (ModelNotFoundException $e) {
            return $this->sendException($e);
        }
        return $this->sendResponse($coupon->toArray(), 'Coupon retrieved successfully');
    }
}
