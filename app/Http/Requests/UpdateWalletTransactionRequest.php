<?php
/*
 * File name: UpdateWalletTransactionRequest.php
 * Last modified: 2021.08.10 at 18:04:10
 * Author: Nexsy Tech - https://nexsy.tech
 * Copyright (c) 2021
 */

namespace App\Http\Requests;

use App\Models\WalletTransaction;
use App\Http\Requests\ApiFormRequest;

class UpdateWalletTransactionRequest extends ApiFormRequest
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
        return WalletTransaction::$rules;
    }
}



