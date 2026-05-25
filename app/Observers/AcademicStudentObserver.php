<?php

namespace App\Observers;

use App\Modules\School\FeesManagement\Actions\GenerateSchoolFeeInvoice;
use App\Modules\School\IdCardManagement\Actions\IssueIdCard;
use App\Modules\School\SessionManagement\Enums\TermStatus;
use App\Modules\School\SessionManagement\Models\Term;
use App\Modules\School\StudentManagement\Models\AcademicStudent;
use Throwable;

class AcademicStudentObserver
{
    public function created(AcademicStudent $academicStudent): void
    {
        // ── ID card ───────────────────────────────────────────────────────────
        try {
            $academicStudent->load('academicClass');

            app(IssueIdCard::class)->handle($academicStudent, [
                'issued_at'           => now()->toDateString(),
                'academic_session_id' => $academicStudent->academicClass?->academic_session_id,
            ]);
        } catch (Throwable $e) {
            logger()->error('Auto ID card issuance failed for AcademicStudent ' . $academicStudent->uuid . ': ' . $e->getMessage());
        }

        // ── Fees ──────────────────────────────────────────────────────────────
        // Auto-generate fees for any term that is already ACTIVE in this session.
        try {
            $academicClass = $academicStudent->relationLoaded('academicClass')
                ? $academicStudent->academicClass
                : $academicStudent->load('academicClass')->academicClass;

            if (! $academicClass) {
                return;
            }

            $activeTerms = Term::where('academic_session_id', $academicClass->academic_session_id)
                ->where('status', TermStatus::ACTIVE->value)
                ->get();

            $action = app(GenerateSchoolFeeInvoice::class);

            foreach ($activeTerms as $term) {
                $action->handle($academicClass, $term->id);
            }
        } catch (Throwable $e) {
            logger()->error('Auto fee generation failed for AcademicStudent ' . $academicStudent->uuid . ': ' . $e->getMessage());
        }
    }
}
