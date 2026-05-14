<?php
/*
 * File name: ServiceAttributeRequest.php
 * Last modified: 2024.02.13
 * Author: HandyKea Development Team
 * Copyright (c) 2024
 */

namespace App\Http\Requests;

use App\Http\Requests\ApiFormRequest;
use Illuminate\Validation\Rule;

/**
 * Form Request for Service Attribute (ServiceQuestion) validation
 * Implements Requirements 4.2, 4.7, 4.8 from Milestone 2
 */
class ServiceAttributeRequest extends ApiFormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     * 
     * Requirements:
     * - 4.2: Validate question text uniqueness within service
     * - 4.7: Validate type enum values (text, number, date, select, multiselect)
     * - 4.8: Validate JSON structure for options and validation_rules
     */
    public function rules(): array
    {
        // For create: get serviceId from route
        // For update: get serviceId from the existing attribute
        $serviceId = $this->route('serviceId');
        $attributeId = $this->route('id');
        
        if (!$serviceId && $attributeId) {
            // This is an update request, get service_id from the attribute
            $attribute = \App\Models\ServiceQuestion::find($attributeId);
            $serviceId = $attribute ? $attribute->e_service_id : null;
        }
        
        $rules = [
            'question' => [
                $this->isMethod('POST') ? 'required' : 'sometimes',
                'string',
                'max:255',
                // Validate uniqueness within service
                Rule::unique('service_questions', 'question')
                    ->where('e_service_id', $serviceId)
                    ->ignore($attributeId),
            ],
            'type' => [
                $this->isMethod('POST') ? 'required' : 'sometimes',
                'string',
                Rule::in(['text', 'number', 'date', 'select', 'multiselect']),
            ],
            'options' => [
                'nullable',
                'string',
                // Options required for select/multiselect types
                function ($attribute, $value, $fail) {
                    $type = $this->input('type');
                    if (in_array($type, ['select', 'multiselect'])) {
                        if (empty($value)) {
                            $fail('The options field is required for select and multiselect types.');
                        } else {
                            // Validate JSON structure
                            $decoded = json_decode($value, true);
                            if (json_last_error() !== JSON_ERROR_NONE) {
                                $fail('The options field must be valid JSON.');
                            } elseif (!is_array($decoded)) {
                                $fail('The options field must be a JSON array.');
                            } elseif (empty($decoded)) {
                                $fail('The options field must contain at least one option.');
                            }
                        }
                    }
                },
            ],
            'validation_rules' => [
                'nullable',
                'string',
                // Validate JSON structure if provided
                function ($attribute, $value, $fail) {
                    if (!empty($value)) {
                        $decoded = json_decode($value, true);
                        if (json_last_error() !== JSON_ERROR_NONE) {
                            $fail('The validation_rules field must be valid JSON.');
                        } elseif (!is_array($decoded)) {
                            $fail('The validation_rules field must be a JSON object.');
                        }
                    }
                },
            ],
            'required' => 'boolean',
            'order' => 'nullable|integer|min:0',
        ];

        return $rules;
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'question.required' => 'The question text is required.',
            'question.unique' => 'A question with this text already exists for this service.',
            'type.required' => 'The question type is required.',
            'type.in' => 'The question type must be one of: text, number, date, select, multiselect.',
            'options.required' => 'Options are required for select and multiselect question types.',
        ];
    }
}
