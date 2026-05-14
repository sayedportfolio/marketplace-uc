<?php

namespace App\Http\Requests;

class StartRegistrationRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'first_name'       => 'required|string|max:100',
            'last_name'        => 'required|string|max:100',
            'email'            => 'required|email|unique:users,email',
            'password'         => 'required|string|min:8',
            'confirm_password' => 'required|same:password',
            'date_of_birth'    => 'required|date|before:-18 years',
            'gender'           => 'required|in:male,female,other',
            'postal_code'      => 'required|string|max:20',
        ];
    }
}
