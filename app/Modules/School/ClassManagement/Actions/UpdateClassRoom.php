<?php

namespace App\Modules\School\ClassManagement\Actions;

use App\Modules\School\ClassManagement\Models\ClassRoom;

class UpdateClassRoom
{
    public function handle(ClassRoom $classRoom, array $data): ClassRoom
    {
        $classRoom->update($data);

        return $classRoom->fresh();
    }
}
