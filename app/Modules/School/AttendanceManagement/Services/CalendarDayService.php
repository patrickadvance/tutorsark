<?php

namespace App\Modules\School\AttendanceManagement\Services;

use App\Modules\School\AttendanceManagement\Models\CalendarEvent;
use Carbon\Carbon;

class CalendarDayService
{
    /**
     * Returns the day status for a given date and attendee type.
     *
     * @param  string  $date          YYYY-MM-DD
     * @param  string  $attendeeType  'students' | 'staff'
     * @return array{status: string, event_title: string|null, event_type: string|null, half_day_period: string|null, applies_to: string|null}
     */
    public function getDayStatus(string $date, string $attendeeType): array
    {
        if (! $this->isWorkingDay($date)) {
            return [
                'status'          => 'weekend',
                'event_title'     => null,
                'event_type'      => null,
                'half_day_period' => null,
                'applies_to'      => null,
            ];
        }

        $event = $this->getBlockingEvent($date, $attendeeType);

        if ($event) {
            return [
                'status'          => $event->isFullDayOff() ? 'holiday' : 'half_day',
                'event_title'     => $event->title,
                'event_type'      => $event->type->value,
                'half_day_period' => $event->half_day_period,
                'applies_to'      => $event->applies_to->value,
            ];
        }

        return [
            'status'          => 'open',
            'event_title'     => null,
            'event_type'      => null,
            'half_day_period' => null,
            'applies_to'      => null,
        ];
    }

    /**
     * Whether the given date falls on a configured working day.
     */
    public function isWorkingDay(string $date): bool
    {
        $workingDays = array_map(
            'intval',
            (array) config('school.attendance.working_days', [1, 2, 3, 4, 5])
        );

        return in_array(Carbon::parse($date)->isoWeekday(), $workingDays, true);
    }

    /**
     * Returns the first blocking CalendarEvent for the given date and attendee type, or null.
     */
    public function getBlockingEvent(string $date, string $attendeeType): ?CalendarEvent
    {
        return CalendarEvent::forDate($date)
            ->blockingFor($attendeeType)
            ->first();
    }

    /**
     * Whether the given HH:MM check-in time is considered late for the attendee type.
     *
     * @param  string  $checkInTime   HH:MM
     * @param  string  $attendeeType  'students' | 'staff'
     */
    public function isLate(string $checkInTime, string $attendeeType = 'students'): bool
    {
        $startTime = $attendeeType === 'staff'
            ? config('school.attendance.staff_start_time', '08:00')
            : config('school.attendance.student_start_time', '08:00');

        $threshold = $attendeeType === 'staff'
            ? (int) config('school.attendance.staff_late_threshold_mins', 15)
            : (int) config('school.attendance.student_late_threshold_mins', 15);

        $limit   = Carbon::today()->setTimeFromTimeString($startTime)->addMinutes($threshold);
        $checkIn = Carbon::today()->setTimeFromTimeString($checkInTime);

        return $checkIn->isAfter($limit);
    }

    /**
     * Returns the HH:MM cutoff time after which a check-in is considered late.
     * Returns null if the relevant start time is not configured.
     *
     * @param  string  $attendeeType  'students' | 'staff'
     */
    public function lateAfterTime(string $attendeeType = 'students'): ?string
    {
        $startTime = $attendeeType === 'staff'
            ? config('school.attendance.staff_start_time')
            : config('school.attendance.student_start_time');

        if (! $startTime) {
            return null;
        }

        $threshold = $attendeeType === 'staff'
            ? (int) config('school.attendance.staff_late_threshold_mins', 15)
            : (int) config('school.attendance.student_late_threshold_mins', 15);

        return Carbon::today()
            ->setTimeFromTimeString($startTime)
            ->addMinutes($threshold)
            ->format('H:i');
    }
}
