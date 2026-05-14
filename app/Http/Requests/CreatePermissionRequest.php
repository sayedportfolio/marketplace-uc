<?php
/**
 * File name: CreatePermissionRequest.php
 * Last modified: 2020.06.07 at 07:02:57
 * Author: Nexsy Tech - https://nexsy.tech
 * Copyright (c) 2020
 *
 */

namespace App\Http\Requests;

use App\Http\Requests\ApiFormRequest;
use Spatie\Permission\Models\Permission;


class CreatePermissionRequest extends ApiFormRequest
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
        return [
            'name' => 'required',
        ];
    }
}



