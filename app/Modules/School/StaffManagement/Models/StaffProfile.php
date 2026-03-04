<?php

namespace App\Modules\School\StaffManagement\Models;

use App\Concerns\HasStatusTracking;
use App\Concerns\HasUuids;
use App\Models\User;
use App\Modules\School\StaffManagement\Enums\EmploymentType;
use App\Modules\School\StaffManagement\Enums\StaffProfileStatus;
use App\Modules\School\StaffManagement\Policies\StaffProfilePolicy;
use Database\Factories\StaffProfileFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Stancl\Tenancy\Database\Concerns\BelongsToTenant;

#[UsePolicy(StaffProfilePolicy::class)]
class StaffProfile extends Model
{
    use HasFactory, HasUuids, SoftDeletes, BelongsToTenant, HasStatusTracking;

    /**
     * The attributes that aren't mass assignable.
     *
     * @var array<int, string>
     */
    protected $guarded = [];

    /**
     * Get the attributes that should be cast.
     */
    protected function casts(): array
    {
        return [
            'status' => StaffProfileStatus::class,
            'employment_type' => EmploymentType::class,
            'status_at' => 'datetime',
            'date_employed' => 'date',
            'probation_ends_at' => 'date',
        ];
    }

    /**
     * Get the route key name for route model binding.
     */
    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    // ──────────────────────────────────────────────
    // Relationships
    // ──────────────────────────────────────────────

    /**
     * The user this staff profile belongs to.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The user who last changed this profile's status.
     */
    public function statusBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'status_by');
    }

    // ──────────────────────────────────────────────
    // Scopes
    // ──────────────────────────────────────────────

    /**
     * Scope for active staff profiles.
     */
    public function scopeActive($query)
    {
        return $query->where('status', StaffProfileStatus::ACTIVE);
    }

    // ──────────────────────────────────────────────
    // Factory
    // ──────────────────────────────────────────────

    /**
     * Create a new factory instance for the model.
     */
    protected static function newFactory(): StaffProfileFactory
    {
        return StaffProfileFactory::new();
    }
}
