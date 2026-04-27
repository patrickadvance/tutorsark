<?php

namespace App\Http\Controllers\School\Api\Widgets\Admin;

use App\Modules\School\ClassManagement\Models\AcademicClass;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ClassCountWidget
{
    public function __invoke(Request $request): JsonResponse
    {
        abort_if(! $request->user()->can('academic-classes.view'), 403);

        return response()->json([
            'count' => AcademicClass::count(),
            'label' => 'Classes',
        ]);
    }
}
