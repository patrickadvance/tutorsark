<?php

namespace App\Modules\School\SessionManagement\Observers;

use App\Modules\School\SessionManagement\Models\Term;


class TermObserver
{
    /**
     * Handle the Term "created" event.
     */
    public function created(Term $term): void
    {
        // Recalculate positions for all terms in this session
        Term::reorderWithinSession($term->academic_session_id);
    }

    /**
     * Handle the Term "updated" event.
     */
    public function updated(Term $term): void
    {
        // Recalculate positions for all terms in this session
        Term::reorderWithinSession($term->academic_session_id);
    }

    /**
     * Handle the Term "deleted" event.
     */
    public function deleted(Term $term): void
    {
        // Recalculate positions for all terms in this session
        Term::reorderWithinSession($term->academic_session_id);
    }

    /**
     * Handle the Term "restored" event.
     */
    public function restored(Term $term): void
    {
        // Recalculate positions for all terms in this session
        Term::reorderWithinSession($term->academic_session_id);
    }

    /**
     * Handle the Term "force deleted" event.
     */
    public function forceDeleted(Term $term): void
    {
        // Recalculate positions for all terms in this session
        Term::reorderWithinSession($term->academic_session_id);
    }
}
