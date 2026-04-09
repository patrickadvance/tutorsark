<?php

namespace App\Modules\School\AttendanceManagement\Models;

use App\Concerns\HasUuids;
use App\Modules\School\AttendanceManagement\Enums\CalendarAppliesTo;
use App\Modules\School\AttendanceManagement\Enums\CalendarEventType;
use App\Modules\School\AttendanceManagement\Policies\CalendarEventPolicy;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Stancl\Tenancy\Database\Concerns\BelongsToTenant;

#[UsePolicy(CalendarEventPolicy::class)]
class CalendarEvent extends Model
{
    /** @use HasFactory<\Database\Factories\CalendarEventFactory> */
    use HasFactory, HasUuids, SoftDeletes, BelongsToTenant;

    protected $guarded = [];

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    protected function casts(): array
    {
        return [
            'date'       => 'date:Y-m-d',
            'end_date'   => 'date:Y-m-d',
            'type'       => CalendarEventType::class,
            'applies_to' => CalendarAppliesTo::class,
            'is_half_day'   => 'boolean',
            'is_recurring'  => 'boolean',
        ];
    }

    // ── Scopes ────────────────────────────────────────────────────────────────

    /** Events that overlap with or cover the given date. */
    public function scopeForDate(Builder $query, string|Carbon $date): Builder
    {
        $d = Carbon::parse($date);

        return $query->where(function ($q) use ($d) {
            $q->where('is_recurring', false)
              ->where('date', '<=', $d->toDateString())
              ->where(function ($inner) use ($d) {
                  // No end_date → single-day event, must match exactly on start date
                  $inner->where(fn ($q) => $q->whereNull('end_date')->where('date', $d->toDateString()))
                        ->orWhere('end_date', '>=', $d->toDateString());
              });
        })->orWhere(function ($q) use ($d) {
            $q->where('is_recurring', true)
              ->whereMonth('date', $d->month)
              ->whereDay('date', $d->day);
        });
    }

    /** Events that block attendance for the given attendee type (holiday / break). */
    public function scopeBlockingFor(Builder $query, string $type): Builder
    {
        return $query->whereIn('type', [
            CalendarEventType::HOLIDAY->value,
            CalendarEventType::BREAK->value,
        ])->where(function ($q) use ($type) {
            $q->where('applies_to', CalendarAppliesTo::ALL->value)
              ->orWhere('applies_to', $type);
        });
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    public function isFullDayOff(): bool
    {
        return ! $this->is_half_day && $this->type->blocksAttendance();
    }

    public function affectsStudents(): bool
    {
        return $this->applies_to->affects('students');
    }

    public function affectsStaff(): bool
    {
        return $this->applies_to->affects('staff');
    }
}
