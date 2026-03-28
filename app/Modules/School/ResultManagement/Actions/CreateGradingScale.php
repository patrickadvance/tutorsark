<?php

namespace App\Modules\School\ResultManagement\Actions;

use App\Modules\School\ResultManagement\Models\GradingScale;
use App\Modules\School\ResultManagement\Models\GradingSystem;

class CreateGradingScale
{
    public function __construct(private ResequenceGradingScales $resequence) {}

    public function handle(GradingSystem $gradingSystem, array $data): GradingScale
    {
        $scale = $gradingSystem->scales()->create($data);

        $this->resequence->handle($gradingSystem);

        return $scale->fresh();
    }
}
