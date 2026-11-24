<?php

namespace App\Modules\School\SessionManagement\Models;

use App\Concerns\HasUuids;
use App\Modules\School\SessionManagement\Enums\TermStatus;
use App\Modules\School\SessionManagement\Observers\TermObserver;
use App\Modules\School\SessionManagement\Policies\TermPolicy;
use App\Modules\School\TransportManagement\Models\TransportSchedule;
use Database\Factories\TermFactory;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Stancl\Tenancy\Database\Concerns\BelongsToTenant;

#[UsePolicy(TermPolicy::class)]
#[ObservedBy(TermObserver::class)]
class Term extends Model
{
    use BelongsToTenant, HasFactory, HasUuids, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $guarded = [];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'position' => 'integer',
        'academic_session_id' => 'integer',
        'start_date' => 'date:Y-m-d',
        'end_date' => 'date:Y-m-d',
        'status' => TermStatus::class,
        'created_at' => 'datetime:Y-m-d H:i:s',
        'updated_at' => 'datetime:Y-m-d H:i:s',
    ];

    /**
     * Route model binding uses UUID.
     */
    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    /**
     * The academic session this term belongs to.
     *
     * @return BelongsTo<AcademicSession, Term>
     */
    public function session(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class, 'academic_session_id');
    }

    public function transportSchedules(): HasMany
    {
        return $this->hasMany(TransportSchedule::class, 'term_id');
    }

    /**
     * Scope a query to only include current terms.
     *
     * @param  mixed  $query
     */
    public function scopeActive($query)
    {
        return $query->where('status', TermStatus::ACTIVE);
    }

    /**
     * Recalculate the position of every non-deleted term in a session,
     * ordered ascending by start_date. Positions are 1-based.
     * Call this after any create, update, or delete that may change start_date.
     */
    public static function reorderWithinSession(int $sessionId): void
    {
        static::query()
            ->where('academic_session_id', $sessionId)
            ->orderBy('start_date')
            ->each(function (self $term, int $index) {
                $term->withoutTimestamps(function () use ($term, $index) {
                    $term->updateQuietly(['position' => $index + 1]);
                });
            });
    }

    /**
     * Sync the term's status based on current date and its start/end dates.
     * Call this after any update to start_date or end_date.
     */
    public function syncStatus(bool $quiet = false): void
    {
        if ($quiet) {
            $this->withoutEvents(fn () => $this->updateStatus());
        } else {
            $this->updateStatus();
        }
    }

    private function updateStatus(): void
    {
        $this->update([
            'status' => self::deriveStatusFromDates(
                $this->start_date->toDateString(),
                $this->end_date->toDateString(),
            )->value,
        ]);
    }

    /**
     * Pure date-based status calculator.
     * Does NOT update DB.
     */
    public static function deriveStatusFromDates(string $startDate, string $endDate): TermStatus
    {
        $today = now()->toDateString();

        return match (true) {
            $today < $startDate => TermStatus::UPCOMING,
            $today > $endDate => TermStatus::COMPLETED,
            default => TermStatus::ACTIVE
        };
    }

    protected static function newFactory(): TermFactory
    {
        return TermFactory::new();
    }
}
