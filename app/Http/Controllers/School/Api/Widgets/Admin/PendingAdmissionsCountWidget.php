<?php

namespace App\Http\Controllers\School\Api\Widgets\Admin;

use App\Modules\School\AdmissionManagement\Enums\ApplicationStatus;
use App\Modules\School\AdmissionManagement\Models\AdmissionApplication;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PendingAdmissionsCountWidget
{
    public function __invoke(Request $request): JsonResponse
    {
        abort_if(! $request->user()->can('admission-applications.view'), 403);

        $pending   = AdmissionApplication::where('status', ApplicationStatus::PENDING)->count();
        $in_review = AdmissionApplication::where('status', ApplicationStatus::IN_REVIEW)->count();

        return response()->json([
            'count'     => $pending + $in_review,
            'pending'   => $pending,
            'in_review' => $in_review,
            'label'     => 'Pending Admissions',
        ]);
    }
}
