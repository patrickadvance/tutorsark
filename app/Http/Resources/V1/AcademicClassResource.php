<?php

namespace App\Http\Resources\V1;

use App\Modules\School\ClassManagement\Models\AcademicClass;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin AcademicClass
 */
class AcademicClassResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'name' => $this->name,
            'status' => $this->status,
            'pupils_count' => $this->whenCounted('students'),
        ];
    }
}
