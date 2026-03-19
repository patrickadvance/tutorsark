<?php

namespace App\Modules\School\SubjectManagement\Actions;

use App\Modules\School\SubjectManagement\Models\Subject;

class CreateSubject
{
    public function handle(array $data): Subject
    {
        return Subject::create($data);
    }
}
