<?php

namespace App\Modules\School\StudentManagement\Actions;

use App\Modules\School\StudentManagement\Models\Guardian;
use App\Modules\School\StudentManagement\Models\StudentProfile;

class CreateGuardian
{
    public function handle(StudentProfile $studentProfile, array $data): Guardian
    {
        return Guardian::create([
            'student_id' => $studentProfile->user_id,
            ...$data,
        ]);
    }
}
