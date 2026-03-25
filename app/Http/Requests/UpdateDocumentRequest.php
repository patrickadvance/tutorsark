<?php

namespace App\Http\Requests;

use App\Enums\DocumentCategory;
use App\Enums\DocumentVisibility;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('document')) ?? false;
    }

    public function rules(): array
    {
        return [
            'name'        => ['nullable', 'string', 'max:255'],
            'category'    => ['nullable', Rule::in(DocumentCategory::values())],
            'visibility'  => ['nullable', Rule::in(DocumentVisibility::values())],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active'   => ['nullable', 'boolean'],
            'sort_order'  => ['nullable', 'integer', 'min:0'],
            'expires_at'  => ['nullable', 'date', 'after:today'],
        ];
    }
}
