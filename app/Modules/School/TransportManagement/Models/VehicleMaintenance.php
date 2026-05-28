<?php

namespace App\Modules\School\TransportManagement\Models;

use App\Concerns\HasUuids;
use App\Models\User;
use App\Modules\School\TransportManagement\Enums\MaintenanceStatus;
use App\Modules\School\TransportManagement\Enums\MaintenanceType;
use App\Modules\School\TransportManagement\Policies\VehicleMaintenancePolicy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Stancl\Tenancy\Database\Concerns\BelongsToTenant;

#[UsePolicy(VehicleMaintenancePolicy::class)]
class VehicleMaintenance extends Model
{
    use HasFactory, HasUuids, SoftDeletes, BelongsToTenant;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'maintenance_type'      => MaintenanceType::class,
            'status'                => MaintenanceStatus::class,
            'scheduled_date'        => 'date:Y-m-d',
            'maintenance_date'      => 'date:Y-m-d',
            'completed_date'        => 'date:Y-m-d',
            'next_maintenance_date' => 'date:Y-m-d',
            'odometer_reading'      => 'integer',
            'next_service_odometer' => 'integer',
            'cost'                  => 'decimal:2',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
