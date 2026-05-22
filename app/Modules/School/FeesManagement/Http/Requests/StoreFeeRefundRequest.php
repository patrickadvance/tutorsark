<?php

namespace App\Modules\School\FeesManagement\Http\Requests;

use App\Enums\MorphAlias;
use App\Modules\School\FeesManagement\Models\FeeInvoice;
use App\Modules\School\FeesManagement\Models\FeeRefund;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreFeeRefundRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', FeeRefund::class);
    }

    public function rules(): array
    {
        /** @var FeeInvoice $feeInvoice */
        $feeInvoice = $this->route('feeInvoice');

        return [
            'bank_account_id' => [
                'required',
                'integer',
                Rule::exists('bank_accounts', 'id')->where(function ($query) use ($feeInvoice) {
                    $query->where('owner_type', MorphAlias::User->value)
                          ->where('owner_id', $feeInvoice->user_id)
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
            'bank_account_id.exists' => 'The selected bank account does not belong to your account or is inactive.',
        ];
    }
}
