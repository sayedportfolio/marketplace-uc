<?php

namespace App\Http\Requests;

class CreateAwardRequest extends ApiFormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'title'       => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'date'        => 'nullable|date',
        ];
    }
}
