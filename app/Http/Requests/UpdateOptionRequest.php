<?php

namespace App\Http\Requests;

use App\Models\Option;

class UpdateOptionRequest extends ApiFormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return Option::$rules;
    }
}
