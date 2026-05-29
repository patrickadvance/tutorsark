<?php

namespace App\Modules\School\FinanceManagement\Http\Requests;

use App\Enums\MorphAlias;
use App\Modules\School\FinanceManagement\Models\InvoiceRefund;
use App\Modules\School\FinanceManagement\Models\Invoice;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreInvoiceRefundRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', InvoiceRefund::class);
    }

    public function rules(): array
    {
        /** @var Invoice $invoice */
        $invoice = $this->route('invoice');

        return [
            'bank_account_id' => [
                'required',
                'integer',
                Rule::exists('bank_accounts', 'id')->where(function ($query) use ($invoice) {
                    $query->where('owner_type', MorphAlias::User->value)
                          ->where('owner_id', $invoice->user_id)
                          ->where('is_active', true);
                }),
            ],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'reason' => ['required', 'string', 'max:1000'],
            'notes'  => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'bank_account_id.exists' => 'The selected bank account does not belong to this student or is inactive.',
        ];
    }
}
