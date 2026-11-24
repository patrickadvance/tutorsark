<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\AcademicClassResource;
use App\Modules\School\ClassManagement\Models\AcademicClass;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class AcademicClassController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', AcademicClass::class);

        return AcademicClassResource::collection(
            AcademicClass::query()->withCount('students')->orderBy('name')->paginate(50)
        );
    }
}
