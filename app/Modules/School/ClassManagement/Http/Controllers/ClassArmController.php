<?php

namespace App\Modules\School\ClassManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\School\ClassManagement\Actions\CreateClassArm;
use App\Modules\School\ClassManagement\Actions\UpdateClassArm;
use App\Modules\School\ClassManagement\Http\Requests\StoreClassArmRequest;
use App\Modules\School\ClassManagement\Http\Requests\UpdateClassArmRequest;
use App\Modules\School\ClassManagement\Models\ClassArm;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;


class ClassArmController extends Controller
{
    use AuthorizesRequests;

    public function store(StoreClassArmRequest $request, CreateClassArm $action): RedirectResponse
    {
        $this->authorize('create', ClassArm::class);

        $schoolClassId = $request->validated()['school_class_id'];

        $created = DB::transaction(function () use ($request, $action, $schoolClassId): bool {
            if (ClassArm::where('school_class_id', $schoolClassId)->lockForUpdate()->count() >= 12) {
                return false;
            }
            $action->handle($request->validated());
            return true;
        });

        if (! $created) {
            return back()->with('error', 'A class cannot have more than 12 arms.');
        }

        return redirect()->back()->with('success', 'Class arm created successfully.');
    }

    public function update(
        UpdateClassArmRequest $request,
        ClassArm              $class_arm,
        UpdateClassArm        $action
    ): RedirectResponse {
        $this->authorize('update', $class_arm);

        $action->handle($class_arm, $request->validated());

        return redirect()->back()->with('success', 'Class arm updated successfully.');
    }
}
