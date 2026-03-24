<?php

namespace App\Modules\School\AdmissionManagement\Actions;

use App\Modules\School\AdmissionManagement\Models\AdmissionApplication;

class UpdateAdmissionApplication
{
    public function handle(AdmissionApplication $application, array $data): AdmissionApplication
    {
        $application->update($data);

        return $application->fresh();
    }
}
