<?php

namespace App\Modules\School\TransportManagement\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTransportRouteRequest extends FormRequest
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
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('transport_routes', 'name')
                    ->where('school_id', tenant('id'))
                    ->whereNull('deleted_at'),
            ],
            'code' => [
                'required',
                'string',
                'max:100',
                Rule::unique('transport_routes', 'code')
                    ->where('school_id', tenant('id'))
                    ->whereNull('deleted_at'),
            ],
            'start_location' => ['required', 'string', 'max:255'],
            'end_location' => ['required', 'string', 'max:255'],
            'estimated_distance_km' => ['nullable', 'numeric', 'min:0'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
