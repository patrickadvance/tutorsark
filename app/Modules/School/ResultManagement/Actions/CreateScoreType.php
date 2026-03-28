<?php

namespace App\Modules\School\ResultManagement\Actions;

use App\Modules\School\ClassManagement\Models\AcademicClass;
use App\Modules\School\ResultManagement\Models\ScoreType;

class CreateScoreType
{
    public function handle(AcademicClass $academicClass, array $data): ScoreType
    {
        return $academicClass->scoreTypes()->create($data);
    }
}
