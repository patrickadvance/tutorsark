<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\Api\Widgets\Admin;

use App\Http\Controllers\Controller;
use App\Modules\School\ClassManagement\Models\AcademicClass;
use App\Modules\School\SessionManagement\Models\AcademicSession;
use App\Modules\School\StaffManagement\Models\StaffProfile;
use App\Modules\School\StudentManagement\Models\AcademicStudent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SchoolStatsWidget extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('academic-classes.view'), 403);

        return response()->json([
            'total_students' => AcademicStudent::count(),
            'total_staff'    => StaffProfile::count(),
            'total_classes'  => AcademicClass::count(),
            'active_sessions' => AcademicSession::where('is_active', true)->count(),
        ]);
    }
}
