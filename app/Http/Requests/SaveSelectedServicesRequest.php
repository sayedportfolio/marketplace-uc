<?php

namespace App\Http\Requests;

use App\Http\Requests\ApiFormRequest;

class SaveSelectedServicesRequest extends ApiFormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'selected_services' => 'required|array|min:1',
            'selected_services.*.service_id' => 'required|integer|exists:e_services,id',
            'selected_services.*.hourly_rate' => 'required|numeric|min:0',
        ];
    }

    public function messages()
    {
        return [
            'selected_services.required' => 'Selected services are required.',
            'selected_services.array' => 'Selected services must be an array.',
            'selected_services.min' => 'Please select at least one service.',
            'selected_services.*.service_id.required' => 'Service ID is required.',
            'selected_services.*.service_id.integer' => 'Service ID must be an integer.',
            'selected_services.*.service_id.exists' => 'Selected service does not exist.',
            'selected_services.*.hourly_rate.required' => 'Hourly rate is required.',
            'selected_services.*.hourly_rate.numeric' => 'Hourly rate must be a number.',
            'selected_services.*.hourly_rate.min' => 'Hourly rate must be at least 0.',
        ];
    }
}
