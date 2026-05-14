<?php

namespace App\Http\Requests;

use App\Http\Requests\ApiFormRequest;
use App\Models\Coupon;

class UpdateCouponRequest extends ApiFormRequest
{

    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        unset(Coupon::$rules['code']);
        return Coupon::$rules;
    }
}


