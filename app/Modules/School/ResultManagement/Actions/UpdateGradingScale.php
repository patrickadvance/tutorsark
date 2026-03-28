<?php

namespace App\Modules\School\ResultManagement\Actions;

use App\Modules\School\ResultManagement\Models\GradingScale;

class UpdateGradingScale
{
    public function __construct(private ResequenceGradingScales $resequence) {}

    public function handle(GradingScale $gradingScale, array $data): GradingScale
    {
        $gradingScale->update($data);

        $this->resequence->handle($gradingScale->gradingSystem);

        return $gradingScale->fresh();
    }
}
