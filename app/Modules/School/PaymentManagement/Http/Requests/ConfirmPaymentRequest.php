<?php

namespace App\Modules\School\PaymentManagement\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ConfirmPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('payment'));
    }

    public function rules(): array
    {
        return [
            'receipt_number' => ['required', 'string', 'max:255'],
        ];
    }
}
