<?php

namespace App\Modules\School\ClassManagement\Actions;

use App\Modules\School\ClassManagement\Models\ClassArm;

class CreateClassArm
{
    public function handle(array $data): ClassArm
    {
        return ClassArm::create($data);
    }
}
