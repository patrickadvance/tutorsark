<?php

namespace App\Modules\School\TransportManagement\Http\Requests;

use App\Modules\School\TransportManagement\Enums\ScheduleType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTransportEnrollmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'user_id'           => ['required', 'integer', Rule::exists('users', 'id')],
            'schedule_type'     => ['required', 'string', Rule::in(ScheduleType::values())],
            'pickup_address_id' => ['nullable', 'integer', Rule::exists('addresses', 'id')],
            'due_date'          => ['nullable', 'date'],
            'notes'             => ['nullable', 'string', 'max:1000'],
        ];
    }
}
