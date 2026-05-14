<?php

namespace App\Modules\Universal\SupportManagement\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreTicketReplyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Policy checked in controller via ticket->reply
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('body')) {
            $this->merge(['body' => clean($this->input('body'))]);
        }
    }

    public function rules(): array
    {
        $isStaff = $this->user()?->hasRole(['super-admin', 'platform-admin', 'customer-support']);

        return [
            'body'          => ['required', 'string', 'max:10000'],
            'is_internal'   => $isStaff ? ['boolean'] : ['sometimes', 'boolean'],
            'attachments'   => ['nullable', 'array', 'max:3'],
            'attachments.*' => ['file', 'max:5120', 'mimes:jpg,jpeg,png,gif,webp,pdf,doc,docx,xls,xlsx,txt,zip'],
        ];
    }
}
