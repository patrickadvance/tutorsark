<?php

namespace App\Modules\School\StudentManagement\Actions;

use App\Enums\SchoolRole;
use App\Modules\School\StudentManagement\Models\StudentProfile;

class CreateStudentProfile
{
    public function handle(array $data): StudentProfile
    {
        $studentProfile = StudentProfile::create($data);

        $studentProfile->user->assignRole(SchoolRole::STUDENT->value);

        return $studentProfile;
    }
}
