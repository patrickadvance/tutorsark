<?php

namespace App\Modules\School\ClassManagement\Actions;

use App\Modules\School\ClassManagement\Models\Division;

class UpdateDivision
{
    public function handle(Division $division, array $data): Division
    {
        $division->update($data);

        return $division->fresh();
    }
}
