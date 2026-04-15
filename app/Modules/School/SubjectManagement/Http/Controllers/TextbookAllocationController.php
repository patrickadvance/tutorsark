<?php

namespace App\Modules\School\SubjectManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\School\SubjectManagement\Models\SubjectAllocation;
use App\Modules\School\SubjectManagement\Models\Textbook;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TextbookAllocationController extends Controller
{
    use AuthorizesRequests;

    public function store(Request $request, Textbook $textbook): RedirectResponse
    {
        $this->authorize('update', $textbook);

        $request->validate([
            'allocation_uuid' => ['required', 'string', 'exists:subject_allocations,uuid'],
        ]);

        $allocation = SubjectAllocation::where('uuid', $request->allocation_uuid)->firstOrFail();

        $textbook->allocations()->syncWithoutDetaching([$allocation->id]);

        return redirect()->back()->with('success', 'Textbook attached to allocation successfully.');
    }

    public function destroy(Textbook $textbook, SubjectAllocation $allocation): RedirectResponse
    {
        $this->authorize('update', $allocation);

        $textbook->allocations()->detach($allocation->id);

        return redirect()->back()->with('success', 'Textbook detached from allocation.');
    }
}
