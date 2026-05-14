<?php

namespace App\Http\Requests;

class CreateEProviderRequest extends ApiFormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'name'               => 'required|string|max:127',
            'description'        => 'nullable|string|max:5000',
            'phone_number'       => 'nullable|digits:10',
            'mobile_number'       => 'nullable|digits:10',
            'availability_range' => 'required|numeric|min:0.01|max:9999999.99',
            'e_provider_type_id' => 'nullable|exists:e_provider_types,id',
        ];
    }
}
