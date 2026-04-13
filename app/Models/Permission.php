<?php

namespace App\Models;

use App\Concerns\HasModules;
use App\Models\Scopes\PlatformPermissionScope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Spatie\Permission\Models\Permission as SpatiePermission;

#[ScopedBy([PlatformPermissionScope::class])]
class Permission extends SpatiePermission
{
    /** @use HasFactory<\Database\Factories\PermissionFactory> */
    use HasModules, HasFactory;

    /**
     * Default Guard namespace for roles and permissions check by spatie.be.
     *
     * @var string
     */
    public $guard_name = 'web';

    protected $casts = [
        'is_default' => 'boolean',
        'is_platform' => 'boolean',
    ];
}
