<?php

namespace App\Services;

use App\Criteria\Coupons\ValidCriteria;
use App\Repositories\CouponRepository;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class CouponService
{
    /** @var CouponRepository */
    protected $couponRepository;

    public function __construct(CouponRepository $couponRepository)
    {
        $this->couponRepository = $couponRepository;
    }

    /** @throws Exception */
    public function findValidByCode($request): mixed
    {
        $this->couponRepository->pushCriteria(new ValidCriteria($request));
        return $this->couponRepository->first();
    }

    /** @throws ModelNotFoundException */
    public function findById(int $id): mixed
    {
        $coupon = $this->couponRepository->findWithoutFail($id);
        if (empty($coupon)) {
            throw new ModelNotFoundException('Coupon not found');
        }
        return $coupon;
    }
}
