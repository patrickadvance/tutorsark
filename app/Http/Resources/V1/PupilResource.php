<?php

namespace App\Http\Resources\V1;

use App\Modules\School\StudentManagement\Models\AcademicStudent;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * An enrolment (pupil in an academic class).
 *
 * @mixin AcademicStudent
 */
class PupilResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'id' => $this->id,
            'name' => $this->whenLoaded('user', fn () => $this->user?->name),
            'email' => $this->whenLoaded('user', fn () => $this->user?->email),
            'class' => AcademicClassResource::make($this->whenLoaded('academicClass')),
            'status' => $this->status,
            'is_active' => $this->is_active,
            'enrolled_at' => $this->enrolled_at?->toDateString(),
        ];
    }
}
