<?php

namespace App\Modules\Universal\SupportManagement\Http\Requests;

use App\Modules\Universal\SupportManagement\Enums\SupportTicketPriority;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSupportTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Policy checked in controller
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('description')) {
            $this->merge(['description' => clean($this->input('description'))]);
        }
    }

    public function rules(): array
    {
        return [
            'title'         => ['required', 'string', 'max:200'],
            'description'   => ['required', 'string', 'max:5000'],
            'priority'      => ['required', Rule::enum(SupportTicketPriority::class)],
            'category_id'   => ['nullable', 'integer', 'exists:ticket_categories,id'],
            'attachments'   => ['nullable', 'array', 'max:3'],
            'attachments.*' => ['file', 'max:5120', 'mimes:jpg,jpeg,png,gif,webp,pdf,doc,docx,xls,xlsx,txt,zip'],
        ];
    }
}
