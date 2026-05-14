<?php
/*
 * File name: CreateTaxRequest.php
 * Last modified: 2021.01.16 at 21:49:01
 * Author: Nexsy Tech - https://nexsy.tech
 * Copyright (c) 2021
 */

namespace App\Http\Requests;

use App\Models\Tax;
use App\Http\Requests\ApiFormRequest;

class CreateTaxRequest extends ApiFormRequest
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
        return Tax::$rules;
    }
}



