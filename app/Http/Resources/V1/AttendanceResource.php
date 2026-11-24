<?php

namespace App\Http\Resources\V1;

use App\Modules\School\AttendanceManagement\Models\Attendance;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Attendance
 */
class AttendanceResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'pupil_id' => $this->attendable_id,
            'date' => $this->date?->toDateString(),
            'status' => $this->status,
            'is_late' => $this->is_late,
            'is_excused' => $this->is_excused,
            'remarks' => $this->remarks,
        ];
    }
}
