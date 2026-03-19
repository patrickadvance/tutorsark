<?php

namespace App\Modules\School\SubjectManagement\Actions;

use App\Modules\School\SubjectManagement\Models\Subject;

class UpdateSubject
{
    public function handle(Subject $subject, array $data): Subject
    {
        $subject->update($data);

        return $subject->fresh();
    }
}
