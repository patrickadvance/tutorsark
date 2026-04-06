<?php

namespace App\Modules\School\FeesManagement\Actions;

use App\Modules\School\FeesManagement\Models\FeeStructure;

class CreateFeeStructure
{
    public function handle(array $data): FeeStructure
    {
        return FeeStructure::create($data);
    }
}
