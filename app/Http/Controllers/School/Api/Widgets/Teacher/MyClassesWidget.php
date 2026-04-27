<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\Api\Widgets\Teacher;

use App\Http\Controllers\Controller;
use App\Modules\School\SubjectManagement\Models\SubjectAllocation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MyClassesWidget extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('academic-classes.view'), 403);

        $classes = SubjectAllocation::where('teacher_id', $request->user()->id)
            ->with([
                'academicClass:id,uuid,name',
                'subject:id,name',
            ])
            ->get()
            ->map(fn ($alloc) => [
                'uuid'    => $alloc->academicClass?->uuid,
                'class'   => $alloc->academicClass?->name,
                'subject' => $alloc->subject?->name,
            ])
            ->unique('uuid')
            ->values();

        return response()->json(['classes' => $classes]);
    }
}
