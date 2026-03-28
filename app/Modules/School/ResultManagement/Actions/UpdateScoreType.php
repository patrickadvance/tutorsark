<?php

namespace App\Modules\School\ResultManagement\Actions;

use App\Modules\School\ResultManagement\Models\ScoreType;

class UpdateScoreType
{
    public function handle(ScoreType $scoreType, array $data): ScoreType
    {
        $scoreType->update($data);

        return $scoreType->fresh();
    }
}
