<?php

namespace App\Http\Controllers\School\Api\Widgets\Admin;

use App\Modules\School\StudentManagement\Models\AcademicStudent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StudentCountWidget
{
    public function __invoke(Request $request): JsonResponse
    {
        abort_if(! $request->user()->can('academic-classes.view'), 403);

        return response()->json([
            'count' => AcademicStudent::count(),
            'label' => 'Students',
        ]);
    }
}
