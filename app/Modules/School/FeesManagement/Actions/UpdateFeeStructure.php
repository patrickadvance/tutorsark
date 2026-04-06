<?php

namespace App\Modules\School\FeesManagement\Actions;

use App\Modules\School\FeesManagement\Models\FeeStructure;

class UpdateFeeStructure
{
    public function handle(FeeStructure $feeStructure, array $data): FeeStructure
    {
        $feeStructure->update($data);

        return $feeStructure->fresh();
    }
}
