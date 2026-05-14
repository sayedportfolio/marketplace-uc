<?php

namespace App\Http\Requests;

use App\Http\Requests\ApiFormRequest;
use App\Models\User;

class CreateUserRequest extends ApiFormRequest
{

    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        User::$rules['password'] = 'required|string|min:6';
        User::$rules['email'] = 'required|string|email|max:255|unique:users';
        return User::$rules;
    }
}


