<?php

namespace App\Modules\School\TransportManagement\Http\Requests;

use App\Modules\School\TransportManagement\Enums\ScheduleType;
use App\Modules\School\TransportManagement\Models\TransportSchedule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTransportScheduleRequest extends FormRequest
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
        /** @var TransportSchedule $schedule */
        $schedule = $this->route('transport_schedule');

        return [
            'academic_session_id' => ['required', 'integer', Rule::exists('academic_sessions', 'id')],
            'term_id'             => ['required', 'integer', Rule::exists('terms', 'id')],
            'transport_route_id'  => [
                'required',
                'integer',
                Rule::exists('transport_routes', 'id'),
            ],
            'vehicle_id'          => [
                'required',
                'integer',
                Rule::exists('vehicles', 'id'),
                Rule::unique('transport_schedules')
                    ->ignore($schedule?->id)
                    ->where('school_id', tenant('id'))
                    ->where('term_id', $this->term_id)
                    ->whereNull('deleted_at'),
            ],
            'driver_id'           => ['required', 'integer', Rule::exists('users', 'id')],
            'is_active'           => ['sometimes', 'boolean'],
            'notes'               => ['nullable', 'string', 'max:1000'],
            'prices'              => ['sometimes', 'array'],
            'prices.*'            => ['nullable', 'numeric', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'vehicle_id.unique' => 'This vehicle is already assigned to a schedule for the selected term.',
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($v) {
            $prices = $this->prices ?? [];
            $hasPrice = collect($prices)->contains(fn ($val) => $val !== null && $val !== '');

            if (! $hasPrice) {
                $v->errors()->add('prices', 'At least one schedule type price must be set.');
            }

            foreach (array_keys($prices) as $key) {
                if (ScheduleType::tryFrom($key) === null) {
                    $v->errors()->add("prices.{$key}", 'Invalid schedule type.');
                }
            }
        });
    }
}
