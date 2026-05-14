<?php
/*
 * File name: UpdateEServiceReviewRequest.php
 * Last modified: 2021.01.23 at 21:01:17
 * Author: Nexsy Tech - https://nexsy.tech
 * Copyright (c) 2021
 */

namespace App\Http\Requests;

use App\Models\EServiceReview;
use App\Http\Requests\ApiFormRequest;

class UpdateEServiceReviewRequest extends ApiFormRequest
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
        return EServiceReview::$rules;
    }
}



