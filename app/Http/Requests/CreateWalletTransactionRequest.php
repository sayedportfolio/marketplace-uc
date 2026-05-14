<?php
/*
 * File name: CreateWalletTransactionRequest.php
 * Last modified: 2021.08.10 at 18:04:14
 * Author: Nexsy Tech - https://nexsy.tech
 * Copyright (c) 2021
 */

namespace App\Http\Requests;

use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Http\Requests\ApiFormRequest;

class CreateWalletTransactionRequest extends ApiFormRequest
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
    public function rules(): array
    {
        if ($this->get('action') == 'debit') {
            $wallet = Wallet::find($this->get('wallet_id'));
            $max = isset($wallet) ? $wallet->balance : 0;
            WalletTransaction::$rules['amount'] = "required|numeric|min:0.01|max:$max";
        }
        return WalletTransaction::$rules;
    }
}



