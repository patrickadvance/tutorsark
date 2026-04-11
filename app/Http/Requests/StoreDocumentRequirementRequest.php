<?php

namespace App\Http\Requests;

use App\Enums\DocumentCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDocumentRequirementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', \App\Models\DocumentRequirement::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'documentable_type' => ['required', 'string', Rule::in(\App\Models\DocumentRequirement::allowedDocumentableTypes())],
            'name'              => ['required', 'string', 'max:255'],
            'description'       => ['nullable', 'string', 'max:1000'],
            'category'          => ['required', Rule::in(DocumentCategory::values())],
            'is_required'       => ['nullable', 'boolean'],
            'allow_multiple'    => ['nullable', 'boolean'],
            'accepted_types'    => ['nullable', 'array'],
            'accepted_types.*'  => ['string', 'max:100'],
            'max_size_kb'       => ['nullable', 'integer', 'min:1'],
        ];
    }
}
