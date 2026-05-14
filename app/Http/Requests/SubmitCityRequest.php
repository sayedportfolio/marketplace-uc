<?php

namespace App\Http\Requests;

use App\Http\Requests\ApiFormRequest;

class SubmitCityRequest extends ApiFormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'cityId' => 'required|integer|exists:cities,id',
        ];
    }

    public function messages()
    {
        return [
            'cityId.required' => 'City ID is required.',
            'cityId.integer' => 'City ID must be an integer.',
            'cityId.exists' => 'Selected city does not exist.',
        ];
    }
}
