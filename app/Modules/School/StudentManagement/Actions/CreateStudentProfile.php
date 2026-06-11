<?php

namespace App\Modules\School\StudentManagement\Actions;

use App\Modules\School\StudentManagement\Models\StudentProfile;

class CreateStudentProfile
{
    public function handle(array $data): StudentProfile
    {
        return StudentProfile::create($data);
    }
}
