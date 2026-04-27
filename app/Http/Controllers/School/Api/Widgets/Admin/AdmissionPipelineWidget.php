<?php

namespace App\Http\Controllers\School\Api\Widgets\Admin;

use App\Modules\School\AdmissionManagement\Enums\ApplicationStatus;
use App\Modules\School\AdmissionManagement\Models\AdmissionApplication;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Returns admission application counts grouped by status.
 * Optionally filtered by ?session_id= (the DB id of an AcademicSession).
 *
 * Gate: admission-applications.view
 */
class AdmissionPipelineWidget
{
    public function __invoke(Request $request): JsonResponse
    {
        abort_if(
            ! $request->user()->can('admission-applications.view'),
            403,
        );

        $query = AdmissionApplication::query();

        if ($sessionId = $request->query('session_id')) {
            $query->where('academic_session_id', $sessionId);
        }

        $counts = $query
            ->selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status')
            ->all();

        $pipeline = collect(ApplicationStatus::cases())->map(fn ($case) => [
            'status'  => $case->value,
            'label'   => $case->label(),
            'count'   => (int) ($counts[$case->value] ?? 0),
            'variant' => $case->badgeVariant(),
        ])->values();

        $total = array_sum(array_column($pipeline->toArray(), 'count'));

        return response()->json([
            'pipeline' => $pipeline,
            'total'    => $total,
        ]);
    }
}
