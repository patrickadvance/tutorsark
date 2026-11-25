<?php

namespace App\Modules\School\SessionManagement\Observers;

use App\Modules\School\FinanceManagement\Jobs\GenerateFeesOnTermActivation;
use App\Modules\School\SessionManagement\Enums\TermStatus;
use App\Modules\School\SessionManagement\Models\Term;

class TermObserver
{
    /**
     * Handle the Term "created" event.
     */
    public function created(Term $term): void
    {
        Term::reorderWithinSession($term->academic_session_id);
        $term->session->syncCode();
        $term->session->syncStatus();
    }

    /**
     * Handle the Term "updated" event.
     */
    public function updated(Term $term): void
    {
        Term::reorderWithinSession($term->academic_session_id);
        $term->session->syncCode();
        $term->session->syncStatus();

        // Auto-generate fees for all students when a term becomes active.
        if ($term->wasChanged('status') && $term->status === TermStatus::ACTIVE) {
            GenerateFeesOnTermActivation::dispatch($term);
        }
    }

    /**
     * Handle the Term "deleted" event.
     */
    public function deleted(Term $term): void
    {
        Term::reorderWithinSession($term->academic_session_id);
        $term->session->syncCode();
        $term->session->syncStatus();
    }

    /**
     * Handle the Term "restored" event.
     */
    public function restored(Term $term): void
    {
        Term::reorderWithinSession($term->academic_session_id);
        $term->session->syncCode();
        $term->session->syncStatus();
    }

    /**
     * Handle the Term "force deleted" event.
     */
    public function forceDeleted(Term $term): void
    {
        Term::reorderWithinSession($term->academic_session_id);
        $term->session->syncCode();
        $term->session->syncStatus();
    }
}
