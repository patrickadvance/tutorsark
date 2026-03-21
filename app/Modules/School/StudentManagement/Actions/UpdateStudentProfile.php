<?php

namespace App\Modules\School\StudentManagement\Actions;

use App\Modules\School\StudentManagement\Models\StudentProfile;

class UpdateStudentProfile
{
    public function handle(StudentProfile $studentProfile, array $data): StudentProfile
    {
        $studentProfile->update($data);

        return $studentProfile;
    }
}
