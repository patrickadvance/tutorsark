<?php

namespace App\Modules\School\ClassManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\School\ClassManagement\Models\AcademicClass;
use App\Modules\School\SubjectManagement\Models\SubjectAllocation;
use App\Modules\School\SubjectManagement\Models\Textbook;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SubjectAllocationTextbookController extends Controller
{
    use AuthorizesRequests;

    public function store(
        Request          $request,
        AcademicClass    $academic_class,
        SubjectAllocation $subject,
    ): RedirectResponse {
        $this->authorize('update', $subject);

        $request->validate([
            'textbook_uuid' => ['required', 'string', 'exists:textbooks,uuid'],
        ]);

        $textbook = Textbook::where('uuid', $request->textbook_uuid)->firstOrFail();

        $subject->textbooks()->syncWithoutDetaching([$textbook->id]);

        return back()->with('success', 'Textbook attached successfully.');
    }

    public function destroy(
        AcademicClass     $academic_class,
        SubjectAllocation $subject,
        Textbook          $textbook,
    ): RedirectResponse {
        $this->authorize('update', $subject);

        $subject->textbooks()->detach($textbook->id);

        return back()->with('success', 'Textbook removed from this allocation.');
    }
}
