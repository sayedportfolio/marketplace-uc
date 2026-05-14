<?php

namespace App\Http\Requests;

class UpdateUserRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'         => 'sometimes|string|max:255',
            'phone_number' => 'sometimes|string|max:50',
            'device_token' => 'sometimes|string',
            'avatar'       => 'sometimes|string',
        ];
    }
}
