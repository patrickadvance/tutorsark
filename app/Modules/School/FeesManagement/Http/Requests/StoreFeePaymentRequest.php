<?php

namespace App\Modules\School\FeesManagement\Http\Requests;

use App\Modules\School\FeesManagement\Enums\PaymentMethod;
use App\Modules\School\FeesManagement\Models\FeePayment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreFeePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', FeePayment::class);
    }

    public function rules(): array
    {
        return [
            'fee_invoice_uuid' => ['required', 'string', 'exists:fee_invoices,uuid'],
            'amount'           => ['required', 'numeric', 'min:0.01'],
            'payment_method'   => ['required', Rule::enum(PaymentMethod::class)],
            'payment_date'     => ['required', 'date', 'before_or_equal:today'],
            'bank_account_id'  => ['required', 'integer', 'exists:bank_accounts,id'],
            'receipt_number'   => ['required', 'string', 'max:255'],
            'reference_number' => ['required', 'string', 'max:255'],
            'notes'            => ['nullable', 'string', 'max:1000'],
        ];
    }
}
