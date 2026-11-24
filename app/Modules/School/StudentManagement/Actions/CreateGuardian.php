<?php

namespace App\Modules\School\StudentManagement\Actions;

use App\Enums\SchoolRole;
use App\Modules\School\StudentManagement\Models\Guardian;
use App\Modules\School\StudentManagement\Models\StudentProfile;

class CreateGuardian
{
    public function handle(StudentProfile $studentProfile, array $data): Guardian
    {
        $guardian = Guardian::create([
            'student_id' => $studentProfile->user_id,
            ...$data,
        ]);

        $guardian->guardian->assignContextRole(SchoolRole::PARENT->value, $studentProfile->user);

        return $guardian;
    }
}
