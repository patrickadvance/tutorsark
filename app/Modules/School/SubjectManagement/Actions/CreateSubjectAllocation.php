<?php

namespace App\Modules\School\SubjectManagement\Actions;

use App\Modules\School\SessionManagement\Models\AcademicClass;
use App\Modules\School\SubjectManagement\Models\SubjectAllocation;

class CreateSubjectAllocation
{
    public function handle(AcademicClass $academicClass, array $data): SubjectAllocation
    {
        return SubjectAllocation::create(array_merge(['academic_class_id' => $academicClass->id], $data));
    }
}
