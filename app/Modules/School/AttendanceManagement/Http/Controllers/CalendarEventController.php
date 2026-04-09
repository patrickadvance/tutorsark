<?php

namespace App\Modules\School\AttendanceManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\School\AttendanceManagement\Enums\CalendarAppliesTo;
use App\Modules\School\AttendanceManagement\Enums\CalendarEventType;
use App\Modules\School\AttendanceManagement\Http\Requests\StoreCalendarEventRequest;
use App\Modules\School\AttendanceManagement\Http\Requests\UpdateCalendarEventRequest;
use App\Modules\School\AttendanceManagement\Models\CalendarEvent;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CalendarEventController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', CalendarEvent::class);

        $year  = $request->integer('year', now()->year);
        $query = CalendarEvent::query()->orderBy('date');

        $query->whereYear('date', $year);

        if ($request->filled('month') && $request->month !== 'all') {
            $query->whereMonth('date', $request->integer('month'));
        }

        if ($request->filled('type') && $request->type !== 'all') {
            $query->where('type', $request->type);
        }

        $events = $query->paginate(25)->withQueryString()->through(fn (CalendarEvent $e) => [
            'uuid'             => $e->uuid,
            'title'            => $e->title,
            'description'      => $e->description,
            'date'             => $e->date->format('Y-m-d'),
            'end_date'         => $e->end_date?->format('Y-m-d'),
            'type'             => $e->type->value,
            'type_label'       => $e->type->label(),
            'type_color'       => $e->type->color(),
            'applies_to'       => $e->applies_to->value,
            'applies_to_label' => $e->applies_to->label(),
            'is_half_day'      => $e->is_half_day,
            'half_day_period'  => $e->half_day_period,
            'is_recurring'     => $e->is_recurring,
            'location'         => $e->location,
        ]);

        return Inertia::render('school/modules/attendance-management/calendar/Index', [
            'events'        => $events,
            'eventTypes'    => CalendarEventType::options(),
            'appliesToOpts' => CalendarAppliesTo::options(),
            'filters'       => [
                'year'  => $year,
                'month' => $request->input('month', 'all'),
                'type'  => $request->input('type', 'all'),
            ],
        ]);
    }

    public function store(StoreCalendarEventRequest $request): RedirectResponse
    {
        CalendarEvent::create($request->validated());

        return back()->with('success', 'Calendar event created successfully.');
    }

    public function update(UpdateCalendarEventRequest $request, CalendarEvent $calendar_event): RedirectResponse
    {
        $calendar_event->update($request->validated());

        return back()->with('success', 'Calendar event updated successfully.');
    }

    public function destroy(CalendarEvent $calendar_event): RedirectResponse
    {
        $this->authorize('delete', $calendar_event);

        $calendar_event->delete();

        return back()->with('success', 'Calendar event deleted.');
    }
}
