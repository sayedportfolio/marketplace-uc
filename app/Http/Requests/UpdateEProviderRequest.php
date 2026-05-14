<?php

namespace App\Http\Requests;

class UpdateEProviderRequest extends ApiFormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'name'               => 'sometimes|string|max:127',
            'description'        => 'nullable|string|max:5000',
            'phone_number'       => 'nullable|digits:10',
            'mobile_number'       => 'nullable|digits:10',
            'availability_range' => 'sometimes|numeric|min:0.01|max:9999999.99',
            'available'          => 'sometimes|boolean',
            'e_provider_type_id' => 'nullable|exists:e_provider_types,id',
        ];
    }
}
