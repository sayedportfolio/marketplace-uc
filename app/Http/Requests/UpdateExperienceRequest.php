<?php

namespace App\Http\Requests;

class UpdateExperienceRequest extends ApiFormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'title'       => 'sometimes|string|max:255',
            'description' => 'nullable|string|max:1000',
            'start_date'  => 'nullable|date',
            'end_date'    => 'nullable|date',
        ];
    }
}
