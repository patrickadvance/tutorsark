<?php

namespace App\Modules\School\TransportManagement\Models;

use App\Concerns\HasStatusTracking;
use App\Concerns\HasUuids;
use App\Modules\School\TransportManagement\Enums\VehicleStatus;
use App\Modules\School\TransportManagement\Policies\VehiclePolicy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Stancl\Tenancy\Database\Concerns\BelongsToTenant;

#[UsePolicy(VehiclePolicy::class)]
class Vehicle extends Model
{
    use HasFactory, HasUuids, SoftDeletes, BelongsToTenant, HasStatusTracking;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'seat_capacity' => 'integer',
            'fuel_capacity' => 'decimal:2',
            'year' => 'integer',
            'is_active' => 'boolean',
            'status' => VehicleStatus::class,
            'status_at' => 'datetime',
            'current_latitude' => 'decimal:7',
            'current_longitude' => 'decimal:7',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(TransportSchedule::class);
    }

    public function fuelLogs(): HasMany
    {
        return $this->hasMany(VehicleFuelLog::class);
    }

    public function maintenances(): HasMany
    {
        return $this->hasMany(VehicleMaintenance::class);
    }
}
