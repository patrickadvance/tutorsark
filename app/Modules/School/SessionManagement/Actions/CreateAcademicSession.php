<?php

namespace App\Modules\School\SessionManagement\Actions;

use App\Modules\School\SessionManagement\Models\AcademicSession;

class CreateAcademicSession
{
    public function handle(array $data): AcademicSession
    {
        return AcademicSession::create($data);
    }
}
