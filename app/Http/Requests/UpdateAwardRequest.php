<?php

namespace App\Http\Requests;

class UpdateAwardRequest extends ApiFormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'title'       => 'sometimes|string|max:255',
            'description' => 'nullable|string|max:1000',
            'date'        => 'nullable|date',
        ];
    }
}
