<?php

namespace App\Models;

use App\Concerns\HasCategories;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Spatie\Permission\Models\Permission as SpatiePermission;

class Permission extends SpatiePermission
{
    /** @use HasFactory<\Database\Factories\PermissionFactory> */
    use HasFactory, HasCategories;

    /**
     * Default Guard namespace for roles and permissions check by spatie.be.
     *
     * @var string
     */
    public $guard_name = 'web';
}
