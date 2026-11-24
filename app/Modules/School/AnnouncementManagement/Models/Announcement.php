<?php

namespace App\Modules\School\AnnouncementManagement\Models;

use App\Concerns\Auditable;
use App\Concerns\HasUuids;
use App\Models\User;
use App\Modules\School\AnnouncementManagement\Enums\AnnouncementType;
use App\Modules\School\AnnouncementManagement\Policies\AnnouncementPolicy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Stancl\Tenancy\Database\Concerns\BelongsToTenant;

#[UsePolicy(AnnouncementPolicy::class)]
class Announcement extends Model
{
    use Auditable, BelongsToTenant, HasFactory, HasUuids, SoftDeletes;

    protected $guarded = [];

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    protected function casts(): array
    {
        return [
            'type' => AnnouncementType::class,
            'target_audience' => 'array',
            'published_at' => 'datetime',
        ];
    }

    // ── Relationships ──────────────────────────────────────────────────────────

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    // ── Helpers ────────────────────────────────────────────────────────────────

    public function isPublished(): bool
    {
        return $this->published_at !== null && $this->published_at->isPast();
    }

    public function isExpired(): bool
    {
        return false;
    }

    public function audienceLabel(): string
    {
        $labels = collect($this->target_audience)->map(fn (string $key) => match ($key) {
            'all' => 'Everyone',
            'staff' => 'Staff',
            'students' => 'Students',
            'parents' => 'Parents / Guardians',
            default => ucfirst($key),
        });

        return $labels->implode(', ');
    }
}
