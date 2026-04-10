<?php

namespace App\Modules\School\TimetableManagement\Models;

use App\Concerns\HasUuids;
use App\Modules\School\ClassManagement\Models\Division;
use App\Modules\School\TimetableManagement\Policies\PeriodPolicy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Stancl\Tenancy\Database\Concerns\BelongsToTenant;

#[UsePolicy(PeriodPolicy::class)]
class Period extends Model
{
    use BelongsToTenant, HasUuids, SoftDeletes;

    protected $table = 'periods';

    protected $guarded = [];

    protected $casts = [
        'is_break'   => 'boolean',
        'created_at' => 'datetime:Y-m-d H:i:s',
        'updated_at' => 'datetime:Y-m-d H:i:s',
    ];

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class, 'division_id');
    }

    public function entries(): HasMany
    {
        return $this->hasMany(TimetableEntry::class, 'period_id');
    }
}
