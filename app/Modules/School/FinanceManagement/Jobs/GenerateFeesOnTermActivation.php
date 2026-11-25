<?php

namespace App\Modules\School\FinanceManagement\Jobs;

use App\Modules\School\ClassManagement\Models\AcademicClass;
use App\Modules\School\FinanceManagement\Actions\GenerateSchoolFeeInvoice;
use App\Modules\School\SessionManagement\Models\Term;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class GenerateFeesOnTermActivation implements ShouldQueue
{
    use Queueable;

    public function __construct(
        protected Term $term,
    ) {}

    public function handle(): void
    {
        /** @var Collection<int, AcademicClass> $classes */
        $classes = AcademicClass::where('academic_session_id', $this->term->academic_session_id)
            ->where('is_active', true)
            ->get();

        $action = app(GenerateSchoolFeeInvoice::class);
        $total = 0;

        foreach ($classes as $academicClass) {
            try {
                $total += $action->handle($academicClass, $this->term->id);
            } catch (Throwable $e) {
                logger()->error(
                    "Auto fee generation failed for AcademicClass {$academicClass->uuid} on term {$this->term->uuid}: ".$e->getMessage()
                );
            }
        }

        logger()->info(
            "Auto fee generation on term activation: {$total} fee record(s) created for term {$this->term->name}."
        );
    }
}
