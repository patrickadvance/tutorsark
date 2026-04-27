<?php

namespace App\Http\Controllers\School\Api\Widgets\Admin;

use App\Modules\School\StaffManagement\Models\StaffProfile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StaffCountWidget
{
    public function __invoke(Request $request): JsonResponse
    {
        abort_if(! $request->user()->can('staff-profiles.view'), 403);

        return response()->json([
            'count' => StaffProfile::count(),
            'label' => 'Staff Members',
        ]);
    }
}
