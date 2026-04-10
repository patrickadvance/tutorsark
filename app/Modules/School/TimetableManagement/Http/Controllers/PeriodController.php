<?php

namespace App\Modules\School\TimetableManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\School\ClassManagement\Models\Division;
use App\Modules\School\TimetableManagement\Http\Requests\StorePeriodRequest;
use App\Modules\School\TimetableManagement\Http\Requests\UpdatePeriodRequest;
use App\Modules\School\TimetableManagement\Models\Period;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class PeriodController extends Controller
{
    use AuthorizesRequests;

    /**
     * List all divisions so the admin can pick which one to manage periods for.
     */
    public function divisions(): Response
    {
        $this->authorize('viewAny', Period::class);

        $divisions = Division::orderBy('order')
            ->orderBy('name')
            ->get()
            ->map(fn (Division $d) => [
                'uuid'         => $d->uuid,
                'name'         => $d->name,
                'period_count' => Period::where('division_id', $d->id)->count(),
            ]);

        return Inertia::render('school/modules/timetable-management/periods/Divisions', [
            'divisions' => $divisions,
        ]);
    }

    /**
     * List & manage periods for a specific division.
     */
    public function index(Division $division): Response
    {
        $this->authorize('viewAny', Period::class);

        $periods = Period::where('division_id', $division->id)
            ->orderBy('start_time')
            ->get()
            ->map(fn (Period $p) => [
                'uuid'       => $p->uuid,
                'name'       => $p->name,
                'start_time' => $p->start_time,
                'end_time'   => $p->end_time,
                'is_break'   => $p->is_break,
            ]);

        return Inertia::render('school/modules/timetable-management/periods/Index', [
            'division' => ['uuid' => $division->uuid, 'name' => $division->name],
            'periods'  => $periods,
        ]);
    }

    public function store(StorePeriodRequest $request, Division $division): RedirectResponse
    {
        $this->authorize('create', Period::class);

        Period::create(array_merge($request->validated(), ['division_id' => $division->id]));

        return redirect()->back()->with('success', 'Period created successfully.');
    }

    public function update(UpdatePeriodRequest $request, Division $division, Period $period): RedirectResponse
    {
        $this->authorize('update', $period);

        $period->update($request->validated());

        return redirect()->back()->with('success', 'Period updated successfully.');
    }

    public function destroy(Division $division, Period $period): RedirectResponse
    {
        $this->authorize('delete', $period);

        $period->delete();

        return redirect()->back()->with('success', 'Period deleted successfully.');
    }
}
