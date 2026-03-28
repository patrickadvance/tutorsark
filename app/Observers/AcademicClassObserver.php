<?php

namespace App\Observers;

use App\Modules\School\ClassManagement\Models\AcademicClass;

class AcademicClassObserver
{
    public function created(AcademicClass $academicClass): void
    {
        $defaults = config('school.default_score_types', []);

        foreach ($defaults as $scoreType) {
            $academicClass->scoreTypes()->create([
                'name'      => $scoreType['name'],
                'code'      => $scoreType['code'],
                'max_score' => $scoreType['max_score'],
                'position'  => $scoreType['position'],
                'is_active' => true,
            ]);
        }
    }
}
