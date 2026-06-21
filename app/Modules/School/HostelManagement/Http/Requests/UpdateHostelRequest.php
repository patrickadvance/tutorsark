<?php

namespace App\Modules\School\HostelManagement\Http\Requests;

use App\Modules\School\HostelManagement\Enums\HostelGender;
use App\Modules\School\HostelManagement\Models\Hostel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateHostelRequest extends FormRequest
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
        /** @var Hostel|null $hostel */
        $hostel = $this->route('hostel');

        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('hostels', 'name')
                    ->where('school_id', tenant('id'))
                    ->whereNull('deleted_at')
                    ->ignore($hostel?->id),
            ],
            'code' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('hostels', 'code')
                    ->where('school_id', tenant('id'))
                    ->whereNull('deleted_at')
                    ->ignore($hostel?->id),
            ],
            'gender' => ['required', 'string', Rule::in(HostelGender::values())],
            'capacity' => ['required', 'integer', 'min:0'],
            'location' => ['nullable', 'string', 'max:255'],
            'warden_id' => ['nullable', 'integer', Rule::exists('users', 'id')],
            'description' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
