<?php

namespace App\Modules\School\StudentManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\School\StudentManagement\Actions\CreateGuardian;
use App\Modules\School\StudentManagement\Actions\UpdateGuardian;
use App\Modules\School\StudentManagement\Http\Requests\StoreGuardianRequest;
use App\Modules\School\StudentManagement\Http\Requests\UpdateGuardianRequest;
use App\Modules\School\StudentManagement\Models\Guardian;
use App\Modules\School\StudentManagement\Models\StudentProfile;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;

class GuardianController extends Controller
{
    use AuthorizesRequests;

    public function store(StoreGuardianRequest $request, StudentProfile $student, CreateGuardian $action): RedirectResponse
    {
        $this->authorize('create', Guardian::class);

        $action->handle($student, $request->validated());

        return redirect()->back()->with('success', 'Guardian added successfully.');
    }

    public function update(UpdateGuardianRequest $request, StudentProfile $student, Guardian $guardian, UpdateGuardian $action): RedirectResponse
    {
        $this->authorize('update', $guardian);

        $action->handle($guardian, $request->validated());

        return redirect()->back()->with('success', 'Guardian updated successfully.');
    }

    public function destroy(StudentProfile $student, Guardian $guardian): RedirectResponse
    {
        $this->authorize('delete', $guardian);

        $guardian->delete();

        return redirect()->back()->with('success', 'Guardian removed successfully.');
    }
}
