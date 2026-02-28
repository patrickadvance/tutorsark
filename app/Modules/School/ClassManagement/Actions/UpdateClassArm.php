<?php

namespace App\Modules\School\ClassManagement\Actions;

use App\Modules\School\ClassManagement\Models\ClassArm;

class UpdateClassArm
{
    public function handle(ClassArm $classArm, array $data): ClassArm
    {
        $classArm->update($data);

        return $classArm->fresh();
    }
}
