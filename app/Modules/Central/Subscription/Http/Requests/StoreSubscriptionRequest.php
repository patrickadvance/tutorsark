<?php

namespace App\Modules\Central\Subscription\Http\Requests;

use App\Enums\BillingCycle;
use App\Enums\SubscriptionStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSubscriptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'school_id'    => ['required', 'integer', Rule::exists('schools', 'id')],
            'plan_id'      => ['required', 'integer', Rule::exists('plans', 'id')],
            'status'       => ['required', Rule::enum(SubscriptionStatus::class)],
            'billing_cycle'=> ['required', Rule::enum(BillingCycle::class)],
            'starts_at'    => ['nullable', 'date'],
        ];
    }
}
