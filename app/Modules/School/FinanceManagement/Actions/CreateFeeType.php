<?php

namespace App\Modules\School\FinanceManagement\Actions;

use App\Modules\School\FinanceManagement\Models\FeeType;

class CreateFeeType
{
    public function handle(array $data): FeeType
    {
        return FeeType::create($data);
    }
}
