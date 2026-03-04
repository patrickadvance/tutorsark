<?php

namespace App\Modules\School\StaffManagement\Models;

use App\Concerns\HasUuids;
use App\Modules\School\StaffManagement\Enums\DepartmentStatus;
use App\Modules\School\StaffManagement\Policies\DepartmentPolicy;
use Database\Factories\DepartmentFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Stancl\Tenancy\Database\Concerns\BelongsToTenant;

#[UsePolicy(DepartmentPolicy::class)]
class Department extends Model
{
    use HasFactory, HasUuids, SoftDeletes, BelongsToTenant;

    /**
     * The attributes that are mass assignable.
     * @var array
     */
    protected $guarded = [];

    /**
     * Get the attributes that should be cast.
     */
    protected function casts(): array
    {
        return [
            'status' => DepartmentStatus::class,
        ];
    }

    /**
     * Get the route key name for route model binding.
     */
    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    /**
     * Scope for active departments.
     */
    public function scopeActive($query)
    {
        return $query->where('status', DepartmentStatus::ACTIVE);
    }

    /**
     * Users assigned to this department (morph many-to-many).
     */
    public function users(): MorphToMany
    {
        return $this->morphedByMany(\App\Models\User::class, 'departmentable')
            ->withTimestamps();
    }

    /**
     * Staff members assigned to this department (users with a staff profile).
     */
    public function staff(): MorphToMany
    {
        return $this->users()->whereHas('staffProfile');
    }

    /**
     * Create a new factory instance for the model.
     */
    protected static function newFactory(): DepartmentFactory
    {
        return DepartmentFactory::new();
    }
}
