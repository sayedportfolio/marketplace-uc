<?php

namespace App\Http\Requests;

class ProviderVerifyPhoneOtpRequest extends ApiFormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'registration_id' => 'required|string',
            'otp'             => 'required|string|size:6',
        ];
    }
}
