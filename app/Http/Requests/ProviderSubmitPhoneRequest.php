<?php

namespace App\Http\Requests;

class ProviderSubmitPhoneRequest extends ApiFormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'registration_id' => 'required|string',
            'country_code'    => 'required|string|max:5',
            'phone_number'    => 'required|string|regex:/^\+[1-9]\d{7,14}$/',
        ];
    }
}
