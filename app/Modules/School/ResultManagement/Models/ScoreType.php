<?php

namespace App\Modules\School\ResultManagement\Models;

use App\Concerns\Auditable;
use App\Concerns\HasUuids;
use App\Modules\School\ClassManagement\Models\AcademicClass;
use App\Modules\School\ResultManagement\Policies\ScoreTypePolicy;
use Database\Factories\ScoreTypeFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Stancl\Tenancy\Database\Concerns\BelongsToTenant;

#[UsePolicy(ScoreTypePolicy::class)]
class ScoreType extends Model
{
    use Auditable, BelongsToTenant, HasFactory, HasUuids, SoftDeletes;

    protected $guarded = [];

    protected $casts = [
        'max_score' => 'decimal:2',
        'is_active' => 'boolean',
        'created_at' => 'datetime:Y-m-d H:i:s',
        'updated_at' => 'datetime:Y-m-d H:i:s',
    ];

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function academicClass(): BelongsTo
    {
        return $this->belongsTo(AcademicClass::class);
    }

    public function scores(): HasMany
    {
        return $this->hasMany(Score::class);
    }

    protected static function newFactory(): ScoreTypeFactory
    {
        return ScoreTypeFactory::new();
    }
}
