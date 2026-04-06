<?php

namespace App\Modules\School\FeesManagement\Actions;

use App\Modules\School\FeesManagement\Models\FeeType;

class CreateFeeType
{
    public function handle(array $data): FeeType
    {
        return FeeType::create($data);
    }
}
