<?php

namespace App\Http\Requests\Staff;

use App\Modules\Universal\SupportManagement\Enums\SupportTicketPriority;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChangeTicketPriorityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Policy checked in controller
    }

    public function rules(): array
    {
        return [
            'priority' => ['required', Rule::enum(SupportTicketPriority::class)],
        ];
    }
}
