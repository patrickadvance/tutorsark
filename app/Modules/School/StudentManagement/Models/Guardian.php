<?php

namespace App\Modules\School\StudentManagement\Models;

use App\Concerns\Auditable;
use App\Concerns\HasUuids;
use App\Enums\GuardianRelationship;
use App\Models\User;
use App\Modules\School\StudentManagement\Policies\GuardianPolicy;
use Database\Factories\GuardianFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Stancl\Tenancy\Database\Concerns\BelongsToTenant;

#[UsePolicy(GuardianPolicy::class)]
class Guardian extends Model
{
    use Auditable, BelongsToTenant, HasFactory, HasUuids, SoftDeletes;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_primary' => 'boolean',
            'relationship' => GuardianRelationship::class,
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    // ── Relationships ───

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function guardian(): BelongsTo
    {
        return $this->belongsTo(User::class, 'guardian_id');
    }

    protected static function newFactory(): GuardianFactory
    {
        return GuardianFactory::new();
    }
}
