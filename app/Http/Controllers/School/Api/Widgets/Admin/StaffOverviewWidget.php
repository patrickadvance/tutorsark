<?php

namespace App\Http\Controllers\School\Api\Widgets\Admin;

use App\Modules\School\StaffManagement\Enums\EmploymentType;
use App\Modules\School\StaffManagement\Enums\StaffProfileStatus;
use App\Modules\School\StaffManagement\Models\StaffProfile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Returns staff count grouped by employment type and a summary by status.
 *
 * Gate: staff-profiles.view
 */
class StaffOverviewWidget
{
    public function __invoke(Request $request): JsonResponse
    {
        abort_if(
            ! $request->user()->can('staff-profiles.view'),
            403,
        );

        // Total & active counts.
        $total  = StaffProfile::count();
        $active = StaffProfile::active()->count();

        // Breakdown by employment type.
        $rawByType = StaffProfile::active()
            ->selectRaw('employment_type, COUNT(*) as count')
            ->groupBy('employment_type')
            ->pluck('count', 'employment_type')
            ->all();

        $byType = collect(EmploymentType::cases())->map(fn ($case) => [
            'type'  => $case->value,
            'label' => $case->label(),
            'count' => (int) ($rawByType[$case->value] ?? 0),
        ])->filter(fn ($item) => $item['count'] > 0)->values();

        return response()->json([
            'total'    => $total,
            'active'   => $active,
            'inactive' => $total - $active,
            'by_type'  => $byType,
        ]);
    }
}
