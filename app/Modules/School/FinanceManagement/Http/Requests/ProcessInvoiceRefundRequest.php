<?php

namespace App\Modules\School\FinanceManagement\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProcessInvoiceRefundRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('process', $this->route('invoiceRefund'));
    }

    public function rules(): array
    {
        return [
            'transfer_reference' => ['required', 'string', 'max:255'],
            'transfer_bank_id'   => [
                'required',
                'integer',
                Rule::exists('bank_accounts', 'id')->where('is_active', true),
            ],
        ];
    }
}
