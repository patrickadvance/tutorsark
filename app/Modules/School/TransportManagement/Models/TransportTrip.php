<?php

namespace App\Modules\School\TransportManagement\Models;

use App\Concerns\HasUuids;
use App\Models\User;
use App\Modules\School\TransportManagement\Enums\ScheduleType;
use App\Modules\School\TransportManagement\Enums\TripStatus;
use App\Modules\School\TransportManagement\Policies\TransportTripPolicy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Stancl\Tenancy\Database\Concerns\BelongsToTenant;

#[UsePolicy(TransportTripPolicy::class)]
class TransportTrip extends Model
{
    use HasFactory, HasUuids, SoftDeletes, BelongsToTenant;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'date'                    => 'date:Y-m-d',
            'schedule_type'           => ScheduleType::class,
            'status'                  => TripStatus::class,
            'total_boarded'           => 'integer',
            'total_absent'            => 'integer',
            'total_delivered'         => 'integer',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    // ── Relationships ──────────────────────────────────────────────────────

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(TransportSchedule::class, 'transport_schedule_id');
    }

    /** Relief driver for this trip (overrides schedule's driver when set). */
    public function reliefDriver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'relief_driver_id');
    }

    /** Relief vehicle for this trip (overrides schedule's vehicle when set). */
    public function reliefVehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class, 'relief_vehicle_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(TransportEnrollment::class, 'transport_schedule_id', 'transport_schedule_id');
    }

    // ── Computed helpers ───────────────────────────────────────────────────

    /**
     * Returns the relief driver if set, otherwise falls back to the schedule's driver.
     * Call $trip->loadMissing(['reliefDriver', 'schedule.driver']) before using.
     */
    public function effectiveDriver(): ?User
    {
        return $this->reliefDriver ?? $this->schedule?->driver;
    }

    /**
     * Returns the relief vehicle if set, otherwise falls back to the schedule's vehicle.
     * Call $trip->loadMissing(['reliefVehicle', 'schedule.vehicle']) before using.
     */
    public function effectiveVehicle(): ?Vehicle
    {
        return $this->reliefVehicle ?? $this->schedule?->vehicle;
    }
}
