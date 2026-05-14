<?php
/*
 * File name: ProviderRegistrationRequest.php
 * Last modified: 2026.02.25 at 10:00:00
 * Author: Nexsy Tech - https://nexsy.tech
 * Copyright (c) 2026
 */

namespace App\Http\Requests;

use App\Http\Requests\ApiFormRequest;

class ProviderRegistrationRequest extends ApiFormRequest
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
        $rules = [
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',
            'phone_number' => 'required|string|regex:/^\+[1-9]\d{7,14}$/|unique:users,phone_number',
            'business_type' => 'required|in:individual,business',
            'categories' => 'required|array|min:1|max:10',
            'categories.*' => 'required|integer|exists:categories,id',
        ];

        // Conditional validation based on business_type
        if ($this->input('business_type') === 'individual') {
            $rules['ird_number'] = 'required|string|max:50';
            $rules['bank_account'] = 'required|string|max:100';
        } elseif ($this->input('business_type') === 'business') {
            $rules['trading_name'] = 'required|string|max:255';
            $rules['gst_number'] = 'required|string|max:50';
            $rules['business_bank_account'] = 'required|string|max:100';
        }

        return $rules;
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array
     */
    public function messages()
    {
        return [
            'categories.required' => 'Please select at least one service category.',
            'categories.min' => 'Please select at least one service category.',
            'categories.max' => 'You can select a maximum of 10 service categories.',
            'categories.*.exists' => 'One or more selected categories are invalid.',
            'business_type.required' => 'Please select a business type.',
            'business_type.in' => 'Business type must be either individual or business.',
            'ird_number.required' => 'IRD number is required for individual business type.',
            'bank_account.required' => 'Bank account is required for individual business type.',
            'trading_name.required' => 'Trading name is required for business type.',
            'gst_number.required' => 'GST number is required for business type.',
            'business_bank_account.required' => 'Business bank account is required for business type.',
        ];
    }
}
