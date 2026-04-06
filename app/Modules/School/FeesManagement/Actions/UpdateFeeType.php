<?php

namespace App\Modules\School\FeesManagement\Actions;

use App\Modules\School\FeesManagement\Models\FeeType;

class UpdateFeeType
{
    public function handle(FeeType $feeType, array $data): FeeType
    {
        $feeType->update($data);

        return $feeType->fresh();
    }
}
