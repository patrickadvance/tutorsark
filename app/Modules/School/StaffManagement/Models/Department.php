<?php

namespace App\Modules\School\StaffManagement\Models;

use App\Concerns\HasRoles;
use App\Concerns\HasStatusTracking;
use App\Concerns\HasUuids;
use App\Models\User;
use App\Modules\School\StaffManagement\Enums\DepartmentStatus;
use App\Modules\School\StaffManagement\Policies\DepartmentPolicy;
use App\Observers\DepartmentObserver;
use Database\Factories\DepartmentFactory;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Stancl\Tenancy\Database\Concerns\BelongsToTenant;

#[UsePolicy(DepartmentPolicy::class)]
#[ObservedBy(DepartmentObserver::class)]
class Department extends Model
{
    use BelongsToTenant, HasFactory, HasRoles, HasStatusTracking, HasUuids, SoftDeletes;

    /**
     * Default guard for Spatie roles/permissions on this model.
     */
    public $guard_name = 'web';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $guarded = [];

    /**
     * Get the attributes that should be cast.
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'status' => DepartmentStatus::class,
            'status_at' => 'datetime',
        ];
    }

    /**
     * Get the route key name for route model binding.
     */
    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', DepartmentStatus::ACTIVE);
    }

    /**
     * The current active Head of Department.
     */
    public function hod(): BelongsTo
    {
        return $this->belongsTo(User::class, 'hod_id');
    }

    /**
     * Users assigned to this department (morph many-to-many).
     */
    public function users(): MorphToMany
    {
        return $this->morphedByMany(User::class, 'departmentable')
            ->withTimestamps();
    }

    /**
     * Staff members assigned to this department (users with a staff profile).
     */
    public function staff(): MorphToMany
    {
        return $this->users()->whereHas('staffProfile');
    }

    protected static function newFactory(): DepartmentFactory
    {
        return DepartmentFactory::new();
    }
}
