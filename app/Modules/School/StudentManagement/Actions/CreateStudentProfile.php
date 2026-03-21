<?php

namespace App\Modules\School\StudentManagement\Actions;

use App\Enums\SchoolRoleEnum;
use App\Modules\School\StudentManagement\Models\StudentProfile;

class CreateStudentProfile
{
    public function handle(array $data): StudentProfile
    {
        $studentProfile = StudentProfile::create($data);

        $studentProfile->user->assignRole(SchoolRoleEnum::STUDENT->value);

        return $studentProfile;
    }
}
