<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * Base FormRequest — enforces unified API response structure for API requests.
 * For web (admin panel) requests, falls back to default Laravel redirect behavior.
 */
abstract class ApiFormRequest extends FormRequest
{
    protected function failedValidation(Validator $validator): void
    {
        // Only override for API/JSON requests — admin panel uses default redirect
        if ($this->expectsJson() || $this->is('api/*')) {
            throw new HttpResponseException(
                response()->json([
                    'success'     => false,
                    'status_code' => 422,
                    'message'     => 'Validation failed',
                    'data'        => null,
                    'errors'      => $validator->errors(),
                ], 422)
            );
        }

        // Default Laravel behavior for web requests (admin panel redirect with errors)
        parent::failedValidation($validator);
    }
}
