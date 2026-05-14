<?php
/*
 * File name: CreateEProviderPayoutRequest.php
 * Last modified: 2021.01.30 at 12:37:41
 * Author: Nexsy Tech - https://nexsy.tech
 * Copyright (c) 2021
 */

namespace App\Http\Requests;

use App\Models\EProviderPayout;
use App\Http\Requests\ApiFormRequest;

class CreateEProviderPayoutRequest extends ApiFormRequest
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
        return EProviderPayout::$rules;
    }
}



