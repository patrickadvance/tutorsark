<?php

namespace App\Modules\School\HostelManagement\Models;

use App\Concerns\HasStatusTracking;
use App\Concerns\HasUuids;
use App\Modules\School\HostelManagement\Enums\HostelAllocationStatus;
use App\Modules\School\HostelManagement\Enums\HostelRoomStatus;
use App\Modules\School\HostelManagement\Policies\HostelRoomPolicy;
use Database\Factories\HostelRoomFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Stancl\Tenancy\Database\Concerns\BelongsToTenant;

#[UsePolicy(HostelRoomPolicy::class)]
class HostelRoom extends Model
{
    use BelongsToTenant, HasFactory, HasStatusTracking, HasUuids, SoftDeletes;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'capacity' => 'integer',
            'status' => HostelRoomStatus::class,
            'status_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    protected static function newFactory(): HostelRoomFactory
    {
        return HostelRoomFactory::new();
    }

    public function hostel(): BelongsTo
    {
        return $this->belongsTo(Hostel::class);
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(HostelAllocation::class);
    }

    public function activeAllocations(): HasMany
    {
        return $this->allocations()->where('status', HostelAllocationStatus::ACTIVE);
    }
}
