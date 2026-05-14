<?php
/*
 * File name: UpdateSlideRequest.php
 * Last modified: 2021.01.25 at 15:38:33
 * Author: Nexsy Tech - https://nexsy.tech
 * Copyright (c) 2021
 */

namespace App\Http\Requests;

use App\Models\Slide;
use App\Http\Requests\ApiFormRequest;

class UpdateSlideRequest extends ApiFormRequest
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
        return Slide::$rules;
    }
}



