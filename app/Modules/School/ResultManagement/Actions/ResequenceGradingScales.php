<?php

namespace App\Modules\School\ResultManagement\Actions;

use App\Modules\School\ResultManagement\Models\GradingSystem;

class ResequenceGradingScales
{
    /**
     * Re-assign position (1-based) to all scales in a grading system,
     * ordered from highest min_score to lowest (best grade = position 1).
     */
    public function handle(GradingSystem $gradingSystem): void
    {
        $gradingSystem->scales()
            ->orderByDesc('min_score')
            ->get()
            ->each(function ($scale, int $index) {
                $scale->updateQuietly(['position' => $index + 1]);
            });
    }
}
