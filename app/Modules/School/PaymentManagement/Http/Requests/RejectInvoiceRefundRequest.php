<?php

namespace App\Modules\School\PaymentManagement\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RejectInvoiceRefundRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('reject', $this->route('invoiceRefund'));
    }

    public function rules(): array
    {
        return [
            'rejection_reason' => ['required', 'string', 'max:1000'],
        ];
    }
}
