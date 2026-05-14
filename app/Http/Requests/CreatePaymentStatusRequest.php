<?php
/*
 * File name: CreatePaymentStatusRequest.php
 * Last modified: 2021.01.12 at 00:22:25
 * Author: Nexsy Tech - https://nexsy.tech
 * Copyright (c) 2021
 */

namespace App\Http\Requests;

use App\Models\PaymentStatus;
use App\Http\Requests\ApiFormRequest;

class CreatePaymentStatusRequest extends ApiFormRequest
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
        return PaymentStatus::$rules;
    }
}



