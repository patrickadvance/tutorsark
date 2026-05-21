<?php

namespace App\Modules\School\AdmissionManagement\Models;

use App\Concerns\HasUuids;
use App\Models\BankAccount;
use App\Modules\School\AdmissionManagement\Policies\AdmissionSchedulePolicy;
use App\Modules\School\SessionManagement\Models\AcademicSession;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Stancl\Tenancy\Database\Concerns\BelongsToTenant;

#[UsePolicy(AdmissionSchedulePolicy::class)]
class AdmissionSchedule extends Model
{
    use HasFactory, HasUuids, SoftDeletes, BelongsToTenant;

    protected $table = 'admission_schedules';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'opens_at'         => 'datetime',
            'closes_at'        => 'datetime',
            'application_fee'  => 'decimal:2',
            'capacity'         => 'integer',
            'requires_payment' => 'boolean',
            'is_active'        => 'boolean',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    // ─── Relations ──────────────────────────────────────────────────────────────

    public function academicSession(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class);
    }

    public function bankAccount(): BelongsTo
    {
        return $this->belongsTo(BankAccount::class);
    }

    public function applications(): HasMany
    {
        return $this->hasMany(AdmissionApplication::class, 'admission_schedule_id');
    }

    // ─── Computed ───────────────────────────────────────────────────────────────

    public function isOpen(): bool
    {
        if (! $this->is_active) {
            return false;
        }

        $now = Carbon::now();

        if ($now->lt($this->opens_at)) {
            return false;
        }

        if ($this->closes_at && $now->gt($this->closes_at)) {
            return false;
        }

        if ($this->capacity !== null && $this->applications()->count() >= $this->capacity) {
            return false;
        }

        return true;
    }

    public function hasApplicationFee(): bool
    {
        return $this->application_fee !== null && $this->application_fee > 0;
    }

    public function remainingCapacity(): ?int
    {
        if ($this->capacity === null) {
            return null;
        }

        return max(0, $this->capacity - $this->applications()->count());
    }
}
