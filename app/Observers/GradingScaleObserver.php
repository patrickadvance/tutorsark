<?php

namespace App\Observers;

use App\Modules\School\ResultManagement\Models\GradingScale;

class GradingScaleObserver
{
    public function creating(GradingScale $gradingScale): void
    {
        // Inherit system status and school_id from parent GradingSystem
        if ($gradingScale->grading_system_id && empty($gradingScale->school_id) && ! $gradingScale->is_system) {
            $parent = \App\Modules\School\ResultManagement\Models\GradingSystem::withoutGlobalScopes()
                ->find($gradingScale->grading_system_id);

            if ($parent) {
                $gradingScale->is_system = $parent->is_system;
                $gradingScale->school_id = $parent->school_id;
            } elseif (tenancy()->initialized) {
                $gradingScale->school_id = tenant('id');
            }
        }
    }
}
