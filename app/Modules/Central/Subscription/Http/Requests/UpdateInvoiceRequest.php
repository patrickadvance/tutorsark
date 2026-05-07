<?php

namespace App\Modules\Central\Subscription\Http\Requests;

use App\Enums\InvoiceStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status'            => ['sometimes', Rule::enum(InvoiceStatus::class)],
            'subtotal'          => ['sometimes', 'numeric', 'min:0'],
            'discount'          => ['sometimes', 'numeric', 'min:0'],
            'due_date'          => ['nullable', 'date'],
            'paid_at'           => ['nullable', 'date'],
            'payment_method'    => ['nullable', 'string', 'max:100'],
            'payment_reference' => ['nullable', 'string', 'max:255'],
            'notes'             => ['nullable', 'string', 'max:1000'],
        ];
    }
}
