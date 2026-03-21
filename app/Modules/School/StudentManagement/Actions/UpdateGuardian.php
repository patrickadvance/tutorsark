<?php

namespace App\Modules\School\StudentManagement\Actions;

use App\Modules\School\StudentManagement\Models\Guardian;

class UpdateGuardian
{
    public function handle(Guardian $guardian, array $data): Guardian
    {
        $guardian->update($data);

        return $guardian;
    }
}
