<?php

namespace App\Modules\School\ClassManagement\Models;

use App\Concerns\HasStatusTracking;
use App\Concerns\HasUuids;
use App\Modules\School\ClassManagement\Enums\ClassRoomStatus;
use App\Modules\School\ClassManagement\Policies\ClassRoomPolicy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Stancl\Tenancy\Database\Concerns\BelongsToTenant;

#[UsePolicy(ClassRoomPolicy::class)]
class ClassRoom extends Model
{
    use HasFactory, SoftDeletes, BelongsToTenant, HasUuids, HasStatusTracking;

    /**
     * The attributes that are mass assignable.
     * @var array
     */
    protected $guarded = [];

    /**
     * The attributes that should be cast to native types.
     * @var array
     */
    protected $casts = [
        'capacity'   => 'integer',
        'is_active'  => 'boolean',
        'status'     => ClassRoomStatus::class,
        'status_at'  => 'datetime:Y-m-d H:i:s',
        'created_at' => 'datetime:Y-m-d H:i:s',
        'updated_at' => 'datetime:Y-m-d H:i:s',
    ];

    /**
     * Scope to only active classrooms.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Route model binding uses UUID.
     */
    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    /**
     * The arms assigned to this classroom.
     * @return HasMany<ClassArm>
     */
    public function arms(): HasMany
    {
        return $this->hasMany(ClassArm::class, 'class_room_id');
    }

}

