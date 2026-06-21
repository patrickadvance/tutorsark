<?php

namespace App\Modules\School\HostelManagement\Http\Requests;

use App\Modules\School\HostelManagement\Models\Hostel;
use App\Modules\School\HostelManagement\Models\HostelRoom;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateHostelRoomRequest extends FormRequest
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
        /** @var Hostel $hostel */
        $hostel = $this->route('hostel');

        /** @var HostelRoom|null $hostelRoom */
        $hostelRoom = $this->route('hostel_room');

        return [
            'room_number' => [
                'required',
                'string',
                'max:100',
                Rule::unique('hostel_rooms', 'room_number')
                    ->where('hostel_id', $hostel->id)
                    ->whereNull('deleted_at')
                    ->ignore($hostelRoom?->id),
            ],
            'floor' => ['nullable', 'string', 'max:100'],
            'capacity' => ['required', 'integer', 'min:1'],
            'room_type' => ['required', 'string', 'max:50'],
        ];
    }
}
