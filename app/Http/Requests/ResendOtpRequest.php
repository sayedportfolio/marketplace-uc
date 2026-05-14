<?php

namespace App\Http\Requests;

class ResendOtpRequest extends ApiFormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'registration_id' => 'required|string',
            'otp_type'        => 'required|in:email,phone',
        ];
    }
}
