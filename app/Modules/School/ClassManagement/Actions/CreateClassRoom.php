<?php

namespace App\Modules\School\ClassManagement\Actions;

use App\Modules\School\ClassManagement\Models\ClassRoom;

class CreateClassRoom
{
    public function handle(array $data): ClassRoom
    {
        return ClassRoom::create($data);
    }
}
