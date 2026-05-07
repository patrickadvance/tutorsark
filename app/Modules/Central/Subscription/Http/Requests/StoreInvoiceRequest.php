<?php

namespace App\Modules\Central\Subscription\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // Required — school_id, billing_cycle, currency are derived from subscription
            'subscription_id'   => ['required', 'integer', Rule::exists('subscriptions', 'id')],
            'class_arms'        => ['required', 'integer', 'min:1', 'max:1000'],
            'include_onboarding'=> ['boolean'],

            // Optional overrides
            'discount'          => ['nullable', 'numeric', 'min:0'],
            'due_date'          => ['nullable', 'date'],
            'payment_method'    => ['nullable', 'string', 'max:100'],
            'payment_reference' => ['nullable', 'string', 'max:255'],
            'notes'             => ['nullable', 'string', 'max:1000'],
        ];
    }
}
