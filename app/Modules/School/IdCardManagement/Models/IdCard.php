<?php

namespace App\Modules\School\IdCardManagement\Models;

use App\Concerns\HasStatusTracking;
use App\Concerns\HasUuids;
use App\Modules\School\IdCardManagement\Enums\IdCardStatus;
use App\Modules\School\IdCardManagement\Policies\IdCardPolicy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use App\Modules\School\SessionManagement\Models\AcademicSession;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Stancl\Tenancy\Database\Concerns\BelongsToTenant;

#[UsePolicy(IdCardPolicy::class)]
class IdCard extends Model
{
    use HasFactory, HasUuids, SoftDeletes, BelongsToTenant, HasStatusTracking;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_active'  => 'boolean',
            'status'     => IdCardStatus::class,
            'issued_at'  => 'date',
            'status_at'  => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    // ── Relationships ───

    public function identifiable(): MorphTo
    {
        return $this->morphTo();
    }

    public function academicSession(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class);
    }

    // ── Helpers ───

    public static function generateCardNumber(): string
    {
        do {
            $number = 'ID-' . now()->format('Y') . '-' . strtoupper(substr(uniqid(), -6));
        } while (self::withTrashed()->where('card_number', $number)->exists());

        return $number;
    }

    // ── Scopes ───

    public function scopeActive($query)
    {
        return $query->where('status', IdCardStatus::ACTIVE);
    }
}
