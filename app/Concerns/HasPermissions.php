<?php

namespace App\Concerns;

use Spatie\Permission\Traits\HasPermissions as SpatieHasPermissions;

trait HasPermissions
{
    use SpatieHasPermissions;

    protected string $guard_name = 'web';
}
