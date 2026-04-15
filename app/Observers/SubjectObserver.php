<?php

namespace App\Observers;

use App\Modules\School\SubjectManagement\Models\Subject;

class SubjectObserver
{
    public function creating(Subject $subject): void
    {
        if (! $subject->is_system && tenancy()->initialized && empty($subject->school_id)) {
            $subject->school_id = tenant('id');
        }
    }
}
