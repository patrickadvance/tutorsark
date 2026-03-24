<?php

namespace App\Modules\School\AdmissionManagement\Actions;

use App\Modules\School\AdmissionManagement\Enums\AdmissionStatus;
use App\Modules\School\AdmissionManagement\Models\Admission;
use App\Modules\School\AdmissionManagement\Models\AdmissionApplication;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class CreateAdmission
{
    public function handle(AdmissionApplication $application, array $data = []): Admission
    {
        return Admission::create([
            'admission_application_id' => $application->id,
            'student_profile_id'       => $application->student_profile_id,
            'class_id'                 => $application->class_id,
            'academic_class_id'        => $data['academic_class_id'] ?? null,
            'academic_session_id'      => $application->academic_session_id,
            'admission_number'         => $data['admission_number'] ?? Admission::generateAdmissionNumber(),
            'status'                   => AdmissionStatus::OFFERED->value,
            'admitted_by'              => Auth::id(),
            'admitted_at'              => now(),
            'notes'                    => $data['notes'] ?? null,
            'acceptance_deadline'      => $data['acceptance_deadline'] ?? null,
            'acceptance_token'         => Str::random(64),
        ]);
    }
}
