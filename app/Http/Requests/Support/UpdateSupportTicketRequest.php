<?php

namespace App\Http\Requests\Support;

use App\Enums\SupportTicketPriority;
use App\Enums\SupportTicketStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSupportTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Policy checked in controller
    }

    public function rules(): array
    {
        return [
            'status'           => ['sometimes', Rule::enum(SupportTicketStatus::class)],
            'priority'         => ['sometimes', Rule::enum(SupportTicketPriority::class)],
            'assigned_to'      => ['sometimes', 'nullable', 'integer', 'exists:users,id'],
            'category_id'      => ['sometimes', 'nullable', 'integer', 'exists:ticket_categories,id'],
            'notify_via_email' => ['sometimes', 'boolean'],
        ];
    }
}
