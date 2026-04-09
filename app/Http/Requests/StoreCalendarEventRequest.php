<?php

namespace App\Http\Requests;

use App\Enums\CalendarAppliesTo;
use App\Enums\CalendarEventType;
use App\Models\CalendarEvent;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCalendarEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', CalendarEvent::class);
    }

    public function rules(): array
    {
        return [
            'title'           => ['required', 'string', 'max:255'],
            'description'     => ['nullable', 'string', 'max:2000'],
            'date'            => ['required', 'date_format:Y-m-d'],
            'end_date'        => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date'],
            'type'            => ['required', Rule::enum(CalendarEventType::class)],
            'applies_to'      => ['required', Rule::enum(CalendarAppliesTo::class)],
            'is_half_day'     => ['boolean'],
            'half_day_period' => ['nullable', 'required_if:is_half_day,true', 'in:morning,afternoon'],
            'is_recurring'    => ['boolean'],
            'location'        => ['nullable', 'string', 'max:255'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if (! $this->boolean('is_half_day')) {
            $this->merge(['half_day_period' => null]);
        }
    }
}

