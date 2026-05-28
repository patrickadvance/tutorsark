<?php

namespace App\Modules\School\TransportManagement\Http\Requests;

use App\Modules\School\AttendanceManagement\Models\Attendance;
use Illuminate\Foundation\Http\FormRequest;

class StoreTransportTripAttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Attendance::class);
    }

    public function rules(): array
    {
        return [
            'records'                  => ['required', 'array'],
            'records.*.attendable_id'  => ['required', 'integer', 'exists:transport_enrollments,id'],
            'records.*.status'         => ['required', 'string', 'in:present,absent'],
            'records.*.is_excused'     => ['sometimes', 'boolean'],
            'records.*.remarks'        => ['nullable', 'string', 'max:500'],
            'records.*.check_in'       => ['nullable', 'date_format:H:i'],
            'records.*.check_out'      => ['nullable', 'date_format:H:i'],
        ];
    }
}
