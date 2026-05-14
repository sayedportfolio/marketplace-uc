<?php

namespace App\Http\Requests;

class VendorSubmitPhoneRequest extends ApiFormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'registration_id' => 'required|string',
            'country_code'    => 'required|string|max:5',
            'phone_number'    => 'required|string|max:20',
        ];
    }
}
