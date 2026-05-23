<?php

namespace App\Modules\School\TransportManagement\Http\Requests;

use App\Modules\School\TransportManagement\Models\TransportRoute;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTransportRouteRequest extends FormRequest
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
        /** @var TransportRoute|null $transportRoute */
        $transportRoute = $this->route('transport_route');

        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('transport_routes', 'name')
                    ->where('school_id', tenant('id'))
                    ->whereNull('deleted_at')
                    ->ignore($transportRoute?->id),
            ],
            'code' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('transport_routes', 'code')
                    ->where('school_id', tenant('id'))
                    ->whereNull('deleted_at')
                    ->ignore($transportRoute?->id),
            ],
            'start_location' => ['required', 'string', 'max:255'],
            'end_location' => ['required', 'string', 'max:255'],
            'estimated_distance_km' => ['nullable', 'numeric', 'min:0'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
