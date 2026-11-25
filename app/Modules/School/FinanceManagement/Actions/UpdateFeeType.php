<?php

namespace App\Modules\School\FinanceManagement\Actions;

use App\Modules\School\FinanceManagement\Models\FeeType;

class UpdateFeeType
{
    public function handle(FeeType $feeType, array $data): FeeType
    {
        $feeType->update($data);

        return $feeType->fresh();
    }
}
