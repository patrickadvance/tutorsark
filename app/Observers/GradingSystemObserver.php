<?php

namespace App\Observers;

use App\Modules\School\ResultManagement\Models\GradingSystem;

class GradingSystemObserver
{
    public function creating(GradingSystem $gradingSystem): void
    {
        if (! $gradingSystem->is_system && tenancy()->initialized && empty($gradingSystem->school_id)) {
            $gradingSystem->school_id = tenant('id');
        }
    }
}
