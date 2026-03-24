<?php

namespace App\Modules\School\AdmissionManagement\Actions;

use App\Modules\School\AdmissionManagement\Models\AdmissionApplication;
use Illuminate\Support\Facades\Auth;

class CreateAdmissionApplication
{
    public function handle(array $data): AdmissionApplication
    {
        $data['reference_code'] = AdmissionApplication::generateReferenceCode();
        $data['submitted_by']   = $data['submitted_by'] ?? Auth::id();
        $data['submitted_at']   = now();

        return AdmissionApplication::create($data);
    }
}
