<?php

namespace App\Http\Requests;

use App\Models\EService;

class UpdateEServiceRequest extends ApiFormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        $rules = EService::$rules;
        $rules['category_id'] = 'nullable|exists:categories,id';
        foreach ($rules as $field => $rule) {
            if (is_string($rule)) {
                $rules[$field] = str_replace('required', 'sometimes', $rule);
            }
        }
        return $rules;
    }
}
