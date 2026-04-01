<?php

namespace App\Observers;

use App\Modules\School\IdCardManagement\Actions\IssueIdCard;
use App\Modules\School\StudentManagement\Models\AcademicStudent;
use Throwable;

class AcademicStudentObserver
{
    public function created(AcademicStudent $academicStudent): void
    {
        try {
            $academicStudent->load('academicClass');

            app(IssueIdCard::class)->handle($academicStudent, [
                'issued_at'           => now()->toDateString(),
                'academic_session_id' => $academicStudent->academicClass?->academic_session_id,
            ]);
        } catch (Throwable $e) {
            logger()->error('Auto ID card issuance failed for AcademicStudent ' . $academicStudent->uuid . ': ' . $e->getMessage());
        }
    }
}
