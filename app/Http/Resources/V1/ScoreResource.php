<?php

namespace App\Http\Resources\V1;

use App\Modules\School\ResultManagement\Models\Score;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Score
 */
class ScoreResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'pupil_id' => $this->academic_student_id,
            'score_type_id' => $this->score_type_id,
            'score' => $this->score === null ? null : (float) $this->score,
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
