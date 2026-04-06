<?php

namespace App\Modules\School\FeesManagement\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ApplyStudentFeeDiscountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        /** @var \App\Modules\School\FeesManagement\Models\StudentFee $studentFee */
        $studentFee = $this->route('studentFee');

        return [
            'discount_amount' => [
                'required',
                'numeric',
                'min:0',
                "max:{$studentFee->amount}",
            ],
            'discount_reason' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'discount_amount.required' => 'A discount amount is required.',
            'discount_amount.numeric'  => 'Discount amount must be a number.',
            'discount_amount.min'      => 'Discount cannot be negative.',
            'discount_amount.max'      => 'Discount cannot exceed the fee amount.',
        ];
    }
}
