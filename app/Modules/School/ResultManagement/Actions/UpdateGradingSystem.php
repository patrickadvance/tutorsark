<?php

namespace App\Modules\School\ResultManagement\Actions;

use App\Modules\School\ResultManagement\Models\GradingSystem;

class UpdateGradingSystem
{
    public function handle(GradingSystem $gradingSystem, array $data): GradingSystem
    {
        $gradingSystem->update($data);

        return $gradingSystem->fresh();
    }
}
