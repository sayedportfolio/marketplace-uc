<?php

namespace App\Http\Requests;

use App\Http\Requests\ApiFormRequest;
use Nwidart\Modules\Facades\Module;

class UploadRequest extends ApiFormRequest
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
    public function rules(): array
    {
        if (!$this->isMethod('POST')) {
            return [];
        }

        if (Module::isActivated('EProviderDocuments')) {
            return [
                'file' => 'mimes:jpeg,png,jpg,gif,svg,pdf,doc,docx,xls,xlsx,ppt,pptx|max:5120',
            ];
        } else {
            return [
                'file' => 'image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            ];
        }
    }

    public function messages(): array
    {
        return [
            'file.image'   => 'Only image files are allowed.',
            'file.mimes'   => 'Unsupported file format. Allowed: JPEG, PNG, JPG, GIF, SVG.',
            'file.max'     => 'File size must not exceed 2MB.',
        ];
    }
}


