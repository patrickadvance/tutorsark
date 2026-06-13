<?php

namespace App\Observers;

use App\Modules\School\ClassManagement\Models\AcademicClass;
use App\Modules\School\StaffManagement\Models\RoleAssignment;

class AcademicClassObserver
{
    public function created(AcademicClass $academicClass): void
    {
        $defaults = config('school.default_score_types', []);

        foreach ($defaults as $scoreType) {
            $academicClass->scoreTypes()->create([
                'name' => $scoreType['name'],
                'code' => $scoreType['code'],
                'max_score' => $scoreType['max_score'],
                'position' => $scoreType['position'],
                'is_active' => true,
            ]);
        }
    }

    public function deleted(AcademicClass $academicClass): void
    {
        RoleAssignment::where('context_type', 'academic_class')
            ->where('context_id', $academicClass->id)
            ->where('is_active', true)
            ->update(['is_active' => false, 'end_at' => now()]);
    }
}
