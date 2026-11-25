<?php

namespace App\Modules\School\FinanceManagement\Jobs;

use App\Modules\School\ClassManagement\Models\AcademicClass;
use App\Modules\School\FinanceManagement\Actions\GenerateSchoolFeeInvoice;
use App\Modules\School\FinanceManagement\Models\FeeStructure;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class GenerateFeesOnStructureCreation implements ShouldQueue
{
    use Queueable;

    public function __construct(
        protected FeeStructure $structure,
    ) {}

    public function handle(): void
    {
        /** @var Collection<int, AcademicClass> $classes */
        $classes = AcademicClass::where('academic_session_id', $this->structure->academic_session_id)
            ->where('school_class_id', $this->structure->school_class_id)
            ->where('is_active', true)
            ->get();

        if ($classes->isEmpty()) {
            return;
        }

        $action = app(GenerateSchoolFeeInvoice::class);
        $total = 0;

        foreach ($classes as $academicClass) {
            try {
                $total += $action->handle($academicClass, $this->structure->term_id);
            } catch (Throwable $e) {
                logger()->error(
                    "Auto fee generation on structure creation failed for AcademicClass {$academicClass->uuid}: ".$e->getMessage()
                );
            }
        }

        logger()->info(
            "Auto fee generation on structure creation: {$total} fee record(s) created (FeeStructure id={$this->structure->id})."
        );
    }
}
