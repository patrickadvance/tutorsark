<?php

namespace App\Observers;

use App\Modules\School\FinanceManagement\Models\FeeType;

class FeeTypeObserver
{
    public function creating(FeeType $feeType): void
    {
        if (! $feeType->is_system && tenancy()->initialized && empty($feeType->school_id)) {
            $feeType->school_id = tenant('id');
        }
    }
}
