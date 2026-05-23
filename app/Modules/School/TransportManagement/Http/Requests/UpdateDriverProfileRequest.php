<?php

namespace App\Modules\School\TransportManagement\Http\Requests;

use App\Modules\School\TransportManagement\Models\DriverProfile;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDriverProfileRequest extends FormRequest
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
        /** @var DriverProfile|null $driverProfile */
        $driverProfile = $this->route('driver_profile');

        return [
            'user_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id'),
                Rule::unique('driver_profiles', 'user_id')
                    ->where('school_id', tenant('id'))
                    ->whereNull('deleted_at')
                    ->ignore($driverProfile?->id),
            ],
            'license_number' => ['required', 'string', 'max:255'],
            'license_class' => ['required', 'string', 'max:50'],
            'license_expires_at' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
