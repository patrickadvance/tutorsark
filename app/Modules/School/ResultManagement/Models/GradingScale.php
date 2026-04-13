<?php

namespace App\Modules\School\ResultManagement\Models;

use App\Concerns\HasUuids;
use App\Modules\School\ResultManagement\Policies\GradingScalePolicy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Stancl\Tenancy\Database\Concerns\BelongsToTenant;

#[UsePolicy(GradingScalePolicy::class)]
class GradingScale extends Model
{
    use HasFactory, SoftDeletes, BelongsToTenant, HasUuids;

    protected $guarded = [];

    protected $casts = [
        'min_score'   => 'decimal:2',
        'max_score'   => 'decimal:2',
        'grade_point' => 'decimal:2',
        'position'    => 'integer',
        'created_at'  => 'datetime:Y-m-d H:i:s',
        'updated_at'  => 'datetime:Y-m-d H:i:s',
    ];

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function gradingSystem(): BelongsTo
    {
        return $this->belongsTo(GradingSystem::class);
    }
}
