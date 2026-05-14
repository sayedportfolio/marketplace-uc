<?php
/*
 * File name: UpdateBookingStatusRequest.php
 * Last modified: 2021.01.25 at 22:00:21
 * Author: Nexsy Tech - https://nexsy.tech
 * Copyright (c) 2021
 */

namespace App\Http\Requests;

use App\Models\BookingStatus;
use App\Http\Requests\ApiFormRequest;

class UpdateBookingStatusRequest extends ApiFormRequest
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
        return BookingStatus::$rules;
    }
}



