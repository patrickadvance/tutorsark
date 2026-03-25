<?php

namespace App\Http\Requests;

use App\Enums\DocumentCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDocumentRequirementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('requirement')) ?? false;
    }

    public function rules(): array
    {
        return [
            'name'             => ['nullable', 'string', 'max:255'],
            'description'      => ['nullable', 'string', 'max:1000'],
            'category'         => ['nullable', Rule::in(DocumentCategory::values())],
            'is_required'      => ['nullable', 'boolean'],
            'allow_multiple'   => ['nullable', 'boolean'],
            'accepted_types'   => ['nullable', 'array'],
            'accepted_types.*' => ['string', 'max:100'],
            'max_size_kb'      => ['nullable', 'integer', 'min:1'],
            'sort_order'       => ['nullable', 'integer', 'min:0'],
            'is_active'        => ['nullable', 'boolean'],
        ];
    }
}
