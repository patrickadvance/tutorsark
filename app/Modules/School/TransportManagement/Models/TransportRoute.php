<?php

namespace App\Modules\School\TransportManagement\Models;

use App\Concerns\HasStatusTracking;
use App\Concerns\HasUuids;
use App\Modules\School\TransportManagement\Enums\TransportRouteStatus;
use App\Modules\School\TransportManagement\Policies\TransportRoutePolicy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Stancl\Tenancy\Database\Concerns\BelongsToTenant;

#[UsePolicy(TransportRoutePolicy::class)]
class TransportRoute extends Model
{
    use HasFactory, HasUuids, HasStatusTracking, SoftDeletes, BelongsToTenant;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'estimated_distance_km' => 'decimal:2',
            'is_active' => 'boolean',
            'status' => TransportRouteStatus::class,
            'status_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

}
