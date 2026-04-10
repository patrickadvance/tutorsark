<?php

namespace App\Modules\School\TimetableManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\School\ClassManagement\Models\ClassRoom;
use App\Modules\School\SubjectManagement\Models\SubjectAllocation;
use App\Modules\School\TimetableManagement\Actions\UpsertTimetableEntry;
use App\Modules\School\TimetableManagement\Http\Requests\StoreTimetableEntryRequest;
use App\Modules\School\TimetableManagement\Models\Period;
use App\Modules\School\TimetableManagement\Models\Timetable;
use App\Modules\School\TimetableManagement\Models\TimetableEntry;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;

class TimetableEntryController extends Controller
{
    use AuthorizesRequests;

    public function store(
        StoreTimetableEntryRequest $request,
        Timetable $timetable,
        UpsertTimetableEntry $action
    ): RedirectResponse {
        $this->authorize('create', TimetableEntry::class);

        $data = $request->validated();

        $period     = Period::where('uuid', $data['period_uuid'])->firstOrFail();
        $allocation = isset($data['subject_allocation_uuid'])
            ? SubjectAllocation::where('uuid', $data['subject_allocation_uuid'])->first()
            : null;
        $classRoom = isset($data['class_room_uuid'])
            ? ClassRoom::where('uuid', $data['class_room_uuid'])->first()
            : null;

        $result = $action->handle(
            $timetable,
            $period,
            $data['day_of_week'],
            $allocation,
            $classRoom,
            $data['notes'] ?? null
        );

        if (! $result['ok']) {
            return redirect()->back()
                ->withErrors([$result['field'] => $result['message']])
                ->withInput();
        }

        return redirect()->back()->with('success', 'Slot updated.');
    }

    public function destroy(Timetable $timetable, TimetableEntry $timetableEntry): RedirectResponse
    {
        $this->authorize('delete', $timetableEntry);

        $timetableEntry->delete();

        return redirect()->back()->with('success', 'Slot cleared.');
    }
}
