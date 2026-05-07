<?php

namespace App\Modules\Central\Subscription\Http\Requests;

use App\Enums\BillingCycle;
use App\Enums\SubscriptionStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSubscriptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'plan_id'             => ['sometimes', 'integer', Rule::exists('plans', 'id')],
            'status'              => ['sometimes', Rule::enum(SubscriptionStatus::class)],
            'billing_cycle'       => ['sometimes', Rule::enum(BillingCycle::class)],
            'starts_at'           => ['nullable', 'date'],
            'cancellation_reason' => ['nullable', 'string', 'max:500'],
        ];
    }
}
