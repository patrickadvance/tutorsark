<?php

namespace App\Modules\School\TransportManagement\Models;

use App\Concerns\HasUuids;
use App\Models\User;
use App\Modules\School\TransportManagement\Policies\VehicleFuelLogPolicy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Stancl\Tenancy\Database\Concerns\BelongsToTenant;

#[UsePolicy(VehicleFuelLogPolicy::class)]
class VehicleFuelLog extends Model
{
    use HasFactory, HasUuids, SoftDeletes, BelongsToTenant;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'fueled_at'        => 'date:Y-m-d',
            'odometer_reading' => 'integer',
            'quantity'         => 'decimal:2',
            'unit_price'       => 'decimal:2',
            'total_cost'       => 'decimal:2',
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
