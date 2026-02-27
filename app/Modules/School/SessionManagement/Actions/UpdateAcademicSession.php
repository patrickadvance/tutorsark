<?php

namespace App\Modules\School\SessionManagement\Actions;

use App\Modules\School\SessionManagement\Models\AcademicSession;

class UpdateAcademicSession
{
    public function handle(AcademicSession $session, array $data): AcademicSession
    {
        $session->update($data);

        return $session->fresh();
    }
}
