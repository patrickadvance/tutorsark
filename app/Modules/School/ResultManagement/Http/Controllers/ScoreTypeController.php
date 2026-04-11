<?php

namespace App\Modules\School\ResultManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\School\ClassManagement\Models\AcademicClass;
use App\Modules\School\ResultManagement\Actions\CreateScoreType;
use App\Modules\School\ResultManagement\Actions\UpdateScoreType;
use App\Modules\School\ResultManagement\Http\Requests\StoreScoreTypeRequest;
use App\Modules\School\ResultManagement\Http\Requests\UpdateScoreTypeRequest;
use App\Modules\School\ResultManagement\Models\ScoreType;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ScoreTypeController extends Controller
{
    use AuthorizesRequests;

    public function index(AcademicClass $academic_class): Response
    {
        $this->authorize('viewAny', ScoreType::class);

        $academic_class->load(['arm.schoolClass.division', 'session']);

        $scoreTypes = $academic_class->scoreTypes()->orderBy('position')->get();

        return Inertia::render('school/modules/class-management/academic-classes/score-types/Index', [
            'academicClass' => [
                'uuid'    => $academic_class->uuid,
                'name'    => $academic_class->name,
                'session' => $academic_class->session
                    ? ['uuid' => $academic_class->session->uuid, 'name' => $academic_class->session->name]
                    : null,
            ],
            'scoreTypes' => $scoreTypes->map(fn (ScoreType $st) => [
                'uuid'      => $st->uuid,
                'name'      => $st->name,
                'code'      => $st->code,
                'max_score' => $st->max_score,
                'position'  => $st->position,
                'is_active' => $st->is_active,
            ]),
        ]);
    }

    public function store(
        StoreScoreTypeRequest $request,
        AcademicClass         $academic_class,
        CreateScoreType       $action
    ): RedirectResponse {
        $this->authorize('create', ScoreType::class);

        $action->handle($academic_class, $request->validated());

        return back()->with('success', 'Score type created successfully.');
    }

    public function update(
        UpdateScoreTypeRequest $request,
        AcademicClass          $academic_class,
        ScoreType              $score_type,
        UpdateScoreType        $action
    ): RedirectResponse {
        $this->authorize('update', $score_type);

        $action->handle($score_type, $request->validated());

        return back()->with('success', 'Score type updated successfully.');
    }

    public function destroy(AcademicClass $academic_class, ScoreType $score_type): RedirectResponse
    {
        $this->authorize('delete', $score_type);

        abort_if(
            $score_type->scores()->exists(),
            422,
            'Cannot delete a score type that already has recorded scores.'
        );

        $score_type->delete();

        return back()->with('success', 'Score type deleted successfully.');
    }
}
