<?php

namespace App\Modules\School\FeesManagement\Observers;

use App\Modules\School\FeesManagement\Jobs\GenerateFeesOnStructureCreation;
use App\Modules\School\FeesManagement\Models\FeeStructure;

class FeeStructureObserver
{
    /**
     * When a non-optional fee structure is created, automatically generate the
     * corresponding fees for every active academic class that the structure applies to.
     */
    public function created(FeeStructure $structure): void
    {
        // Optional fees are added per-student manually — skip auto-generation.
        if ($structure->is_optional) {
            return;
        }

        GenerateFeesOnStructureCreation::dispatch($structure);
    }
}
