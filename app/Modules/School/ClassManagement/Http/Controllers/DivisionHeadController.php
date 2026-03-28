<?php

namespace App\Modules\School\ClassManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\School\ClassManagement\Models\Division;
use App\Modules\School\ClassManagement\Models\DivisionHead;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DivisionHeadController extends Controller
{
    use AuthorizesRequests;

    /**
     * Assign (or reassign) a division head for a given session.
     * Uses updateOrCreate so the same form covers both create and update.
     */
    public function store(Request $request, Division $division): RedirectResponse
    {
        $this->authorize('update', $division);

        $data = $request->validate([
            'academic_session_id' => ['required', 'integer', 'exists:academic_sessions,id'],
            'user_id'             => ['required', 'integer', 'exists:users,id'],
        ]);

        DivisionHead::updateOrCreate(
            [
                'division_id'          => $division->id,
                'academic_session_id'  => $data['academic_session_id'],
            ],
            [
                'school_id' => Auth::user()->school_id ?? tenant('id'),
                'user_id'   => $data['user_id'],
            ]
        );

        return back()->with('success', 'Division head assigned successfully.');
    }

    /**
     * Remove a division head assignment.
     */
    public function destroy(Division $division, DivisionHead $division_head): RedirectResponse
    {
        $this->authorize('update', $division);

        abort_if($division_head->division_id !== $division->id, 403);

        $division_head->delete();

        return back()->with('success', 'Division head removed.');
    }
}
