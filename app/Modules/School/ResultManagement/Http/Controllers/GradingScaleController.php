<?php

namespace App\Modules\School\ResultManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\School\ResultManagement\Actions\CreateGradingScale;
use App\Modules\School\ResultManagement\Actions\ResequenceGradingScales;
use App\Modules\School\ResultManagement\Actions\UpdateGradingScale;
use App\Modules\School\ResultManagement\Http\Requests\StoreGradingScaleRequest;
use App\Modules\School\ResultManagement\Http\Requests\UpdateGradingScaleRequest;
use App\Modules\School\ResultManagement\Models\GradingScale;
use App\Modules\School\ResultManagement\Models\GradingSystem;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;

class GradingScaleController extends Controller
{
    use AuthorizesRequests;

    public function store(
        StoreGradingScaleRequest $request,
        GradingSystem            $gradingSystem,
        CreateGradingScale       $action
    ): RedirectResponse {
        $this->authorize('update', $gradingSystem);

        $action->handle($gradingSystem, $request->validated());

        return back()->with('success', 'Scale added successfully.');
    }

    public function update(
        UpdateGradingScaleRequest $request,
        GradingSystem             $gradingSystem,
        GradingScale              $gradingScale,
        UpdateGradingScale        $action
    ): RedirectResponse {
        $this->authorize('update', $gradingSystem);

        abort_if((int) $gradingScale->grading_system_id !== (int) $gradingSystem->id, 404);
        abort_if(
            $gradingSystem->subjectResults()->where('is_published', true)->exists(),
            403,
            'Grading scales cannot be modified once results have been published.'
        );

        $action->handle($gradingScale, $request->validated());

        return back()->with('success', 'Scale updated successfully.');
    }

    public function destroy(
        GradingSystem             $gradingSystem,
        GradingScale              $gradingScale,
        ResequenceGradingScales   $resequence,
    ): RedirectResponse {
        $this->authorize('update', $gradingSystem);

        abort_if((int) $gradingScale->grading_system_id !== (int) $gradingSystem->id, 404);
        abort_if(
            $gradingSystem->subjectResults()->where('is_published', true)->exists(),
            403,
            'Grading scales cannot be modified once results have been published.'
        );

        $gradingScale->delete();

        $resequence->handle($gradingSystem);

        return back()->with('success', 'Scale deleted successfully.');
    }
}
