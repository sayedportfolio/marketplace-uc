<?php

namespace App\Http\Requests;

class UpdateAddressRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'address'     => 'sometimes|string|max:500',
            'latitude'    => 'sometimes|numeric|between:-90,90',
            'longitude'   => 'sometimes|numeric|between:-180,180',
            'description' => 'nullable|string|max:255',
        ];
    }
}
