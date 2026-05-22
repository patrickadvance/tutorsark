<?php

namespace App\Modules\School\PaymentManagement\Http\Requests;

use App\Enums\MorphAlias;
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
            'bank_account_id'  => [
                'required',
                'integer',
                Rule::exists('bank_accounts', 'id')
                    ->where('owner_type', MorphAlias::School->value)
                    ->where('owner_id', tenancy()->tenant->getKey())
                    ->where('is_active', true),
            ],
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
