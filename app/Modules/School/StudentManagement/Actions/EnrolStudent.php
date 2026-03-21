<?php

namespace App\Modules\School\StudentManagement\Actions;

use App\Modules\School\StudentManagement\Models\AcademicStudent;

class EnrolStudent
{
    public function handle(array $data): AcademicStudent
    {
        return AcademicStudent::create($data);
    }
}
