<?php

namespace App\Modules\School\ResultManagement\Actions;

use App\Modules\School\ResultManagement\Models\GradingSystem;

class CreateGradingSystem
{
    public function handle(array $data): GradingSystem
    {
        return GradingSystem::create($data);
    }
}
