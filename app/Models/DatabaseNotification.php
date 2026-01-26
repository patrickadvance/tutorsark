<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Notifications\DatabaseNotification as BaseDatabaseNotification;
use Stancl\Tenancy\Database\Concerns\BelongsToTenant;

class DatabaseNotification extends BaseDatabaseNotification
{
    use BelongsToTenant, SoftDeletes;
}
