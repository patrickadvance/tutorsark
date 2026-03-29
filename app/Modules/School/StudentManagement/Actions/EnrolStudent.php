<?php

namespace App\Modules\School\StudentManagement\Actions;

use App\Modules\School\ClassManagement\Enums\AcademicClassStatus;
use App\Modules\School\ClassManagement\Models\AcademicClass;
use App\Modules\School\StudentManagement\Enums\EnrollmentStatus;
use App\Modules\School\StudentManagement\Models\AcademicStudent;

class EnrolStudent
{
    public function handle(array $data): AcademicStudent
    {
        $class = AcademicClass::with('classRoom')->lockForUpdate()->findOrFail($data['academic_class_id']);

        $limit = $class->classRoom?->capacity ?? 0;

        if ($limit > 0) {
            $enrolled = AcademicStudent::where('academic_class_id', $class->id)
                ->where('status', EnrollmentStatus::ENROLLED->value)
                ->count();

            if ($enrolled >= $limit) {
                throw new \RuntimeException(
                    "Class \"" . $class->name . "\" has reached its maximum capacity of {$limit} student(s)."
                );
            }
        }

        $student = AcademicStudent::create($data);

        if ($class->status !== AcademicClassStatus::ACTIVE) {
            $class->changeStatus(AcademicClassStatus::ACTIVE);
        }

        return $student;
    }
}
