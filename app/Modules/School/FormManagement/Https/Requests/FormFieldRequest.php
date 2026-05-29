<?php

namespace App\Modules\School\FormManagement\Https\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FormFieldRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'input_type_id'  => [
                'required',
                'integer',
                Rule::exists('input_types', 'id')->where(fn ($query) => $query->where('active', true)->where('name', '!=', 'file')),
            ],
            'label'          => ['required', 'string', 'max:255'],
            'name'           => ['required', 'string', 'max:255'],
            'description'    => ['nullable', 'string', 'max:1000'],
            'placeholder'    => ['nullable', 'string', 'max:255'],
            'default_value'  => ['nullable', 'string', 'max:1000'],
            'is_required'    => ['boolean'],
            'max_length'     => ['nullable', 'integer', 'min:1', 'max:65535'],
            'options'        => ['nullable', 'array'],
            'options.*.label'=> ['required_with:options', 'string', 'max:255'],
            'options.*.value'=> ['required_with:options', 'string', 'max:255'],
            'validation_rules'=> ['nullable', 'array'],
            'multiple'       => ['boolean'],
            'max_files'      => ['nullable', 'integer', 'min:1', 'max:20'],
            'max_size'       => ['nullable', 'integer', 'min:1024'],
            'allowed_types'  => ['nullable', 'array'],
            'allowed_types.*'=> ['string', 'in:pdf,doc,docx,xls,xlsx,ppt,pptx,txt,jpg,jpeg,png,gif,zip,rar'],
            'order'          => ['integer', 'min:0'],
        ];
    }

    public static function syncRules(): array
    {
        return [
            'fields'                       => ['nullable', 'array'],
            'fields.*.uuid'                => ['nullable', 'string'],
            'fields.*.input_type_id'       => [
                'required_with:fields',
                'integer',
                Rule::exists('input_types', 'id')->where(fn ($query) => $query->where('active', true)->where('name', '!=', 'file')),
            ],
            'fields.*.label'               => ['required_with:fields', 'string', 'max:255'],
            'fields.*.name'                => ['required_with:fields', 'string', 'max:255'],
            'fields.*.description'         => ['nullable', 'string', 'max:1000'],
            'fields.*.placeholder'         => ['nullable', 'string', 'max:255'],
            'fields.*.default_value'       => ['nullable', 'string', 'max:1000'],
            'fields.*.is_required'         => ['boolean'],
            'fields.*.max_length'          => ['nullable', 'integer', 'min:1', 'max:65535'],
            'fields.*.options'             => ['nullable', 'array'],
            'fields.*.options.*.label'     => ['required_with:fields.*.options', 'string', 'max:255'],
            'fields.*.options.*.value'     => ['required_with:fields.*.options', 'string', 'max:255'],
            'fields.*.multiple'            => ['boolean'],
            'fields.*.max_files'           => ['nullable', 'integer', 'min:1', 'max:20'],
            'fields.*.max_size'            => ['nullable', 'integer', 'min:1024'],
            'fields.*.allowed_types'       => ['nullable', 'array'],
            'fields.*.allowed_types.*'     => ['string', 'in:pdf,doc,docx,xls,xlsx,ppt,pptx,txt,jpg,jpeg,png,gif,zip,rar'],
            'fields.*.order'               => ['integer', 'min:0'],
        ];
    }
}
