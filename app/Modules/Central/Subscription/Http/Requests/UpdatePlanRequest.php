<?php

namespace App\Modules\Central\Subscription\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $planId = $this->route('plan')?->id;

        return [
            'name'           => ['sometimes', 'string', 'max:100', Rule::unique('plans', 'name')->ignore($planId)],
            'description'    => ['nullable', 'string', 'max:500'],
            'prices'            => ['sometimes', 'array', 'min:1'],
            'prices.*'          => ['numeric', 'min:0'],
            'currency'          => ['nullable', 'string', 'size:3'],
            'limits'            => ['nullable', 'array'],
            'limits.class_arms' => ['nullable', 'integer', 'min:1'],
            'limits.students'   => ['nullable', 'integer', 'min:1'],
            'limits.staff'      => ['nullable', 'integer', 'min:1'],
            'limits.storage_gb' => ['nullable', 'integer', 'min:1'],
            'trial_days'     => ['nullable', 'integer', 'min:0'],
            'is_active'      => ['boolean'],
            'is_featured'    => ['boolean'],
            'sort_order'     => ['nullable', 'integer', 'min:0'],
            'module_ids'     => ['nullable', 'array'],
            'module_ids.*'   => ['integer', 'exists:modules,id'],
        ];
    }
}
