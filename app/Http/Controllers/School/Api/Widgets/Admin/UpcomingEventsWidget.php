<?php

namespace App\Http\Controllers\School\Api\Widgets\Admin;

use App\Modules\School\AttendanceManagement\Models\CalendarEvent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Returns the next 5 upcoming calendar events (today or future).
 * Not filterable — always shows what's coming next.
 *
 * Gate: calendar-events.view
 */
class UpcomingEventsWidget
{
    public function __invoke(Request $request): JsonResponse
    {
        abort_if(
            ! $request->user()->can('calendar-events.view'),
            403,
        );

        $events = CalendarEvent::query()
            ->where('date', '>=', now()->toDateString())
            ->orderBy('date')
            ->take(5)
            ->get(['id', 'title', 'date', 'end_date', 'type', 'applies_to', 'is_half_day', 'is_recurring'])
            ->map(fn ($e) => [
                'title'       => $e->title,
                'date'        => $e->date?->toDateString(),
                'end_date'    => $e->end_date?->toDateString(),
                'type'        => $e->type?->value,
                'type_label'  => $e->type?->label(),
                'type_color'  => $e->type?->color(),
                'applies_to'  => $e->applies_to?->value,
                'is_half_day' => (bool) $e->is_half_day,
            ]);

        return response()->json(['events' => $events]);
    }
}
