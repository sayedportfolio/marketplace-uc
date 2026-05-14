<?php

namespace App\Http\Requests;

use App\Models\Option;

class CreateOptionRequest extends ApiFormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return Option::$rules;
    }
}
