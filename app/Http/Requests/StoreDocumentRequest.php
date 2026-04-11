<?php

namespace App\Http\Requests;

use App\Enums\DocumentCategory;
use App\Enums\DocumentVisibility;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', \App\Models\Document::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'documentable_type'       => ['required', 'string', Rule::in(\App\Models\DocumentRequirement::allowedDocumentableTypes())],
            'documentable_id'         => ['required', 'integer', 'min:1'],
            'document_requirement_id' => ['nullable', 'string', 'exists:document_requirements,uuid'],
            'file'                    => ['required', 'file', 'max:20480'],
            'name'                    => ['nullable', 'string', 'max:255'],
            'category'                => ['nullable', Rule::in(DocumentCategory::values())],
            'visibility'              => ['nullable', Rule::in(DocumentVisibility::values())],
            'description'             => ['nullable', 'string', 'max:1000'],
        ];
    }
}
