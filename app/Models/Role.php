<?php

namespace App\Models;

use App\Concerns\Auditable;
use App\Enums\RoleGrantMode;
use Database\Factories\RoleFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Spatie\Permission\Models\Role as SpatieRole;
use Stancl\Tenancy\Database\Concerns\BelongsToTenant;

class Role extends SpatieRole
{
    /** @use HasFactory<RoleFactory> */
    use Auditable, BelongsToTenant, HasFactory;

    /**
     * Default Guard namespace for roles and permissions check by spatie.be.
     *
     * @var string
     */
    public $guard_name = 'web';

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'is_system' => 'boolean',
        'grant_mode' => RoleGrantMode::class,
    ];

    /**
     * The attributes that should be appended to the model's array form.
     *
     * @var array
     */
    protected $appends = [
        'permissions_count',
    ];

    /**
     * Get the permissions count attribute.
     */
    protected function permissionsCount(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->permissions()->count(),
        );
    }
}
