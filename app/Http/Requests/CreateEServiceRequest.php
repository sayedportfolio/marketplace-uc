<?php

namespace App\Http\Requests;

use App\Models\EService;

class CreateEServiceRequest extends ApiFormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        $rules = EService::$rules;
        $rules['category_id'] = 'required|exists:categories,id';
        return $rules;
    }
}
