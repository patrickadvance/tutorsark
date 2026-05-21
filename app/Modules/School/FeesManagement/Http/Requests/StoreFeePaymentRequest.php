<?php

namespace App\Modules\School\FeesManagement\Http\Requests;

use App\Modules\School\PaymentManagement\Models\Payment;
use App\Modules\School\FeesManagement\Enums\PaymentMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreFeePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Payment::class);
    }

    public function rules(): array
    {
        return [
            'amount'           => ['required', 'numeric', 'min:0.01'],
            'channel'          => ['required', Rule::enum(PaymentMethod::class)],
            'paid_at'          => ['required', 'date', 'before_or_equal:now'],
            'bank_account_id'  => ['required', 'integer', 'exists:bank_accounts,id'],
            'reference_number' => [
                'required',
                'string',
                'max:255',
                Rule::unique('payments', 'reference_number')
                    ->where('school_id', tenancy()->tenant->getKey())
                    ->whereNull('deleted_at'),
            ],
            'notes'            => ['nullable', 'string', 'max:1000'],
        ];
    }
}
