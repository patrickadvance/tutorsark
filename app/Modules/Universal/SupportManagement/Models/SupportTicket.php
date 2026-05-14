<?php

namespace App\Modules\Universal\SupportManagement\Models;

use App\Concerns\HasDocuments;
use App\Concerns\HasStatusTracking;
use App\Concerns\HasUuids;
use App\Models\Scopes\SchoolScope;
use App\Models\User;
use App\Modules\Universal\SupportManagement\Enums\SupportTicketPriority;
use App\Modules\Universal\SupportManagement\Enums\SupportTicketStatus;
use App\Modules\Universal\SupportManagement\Policies\SupportTicketPolicy;
use Database\Factories\SupportTicketFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[UsePolicy(SupportTicketPolicy::class)]
#[UseFactory(SupportTicketFactory::class)]
class SupportTicket extends Model
{
    use HasFactory, HasDocuments, HasStatusTracking, HasUuids, SoftDeletes;

    protected $fillable = [
        'school_id',
        'submitter_id',
        'assigned_to',
        'category_id',
        'title',
        'description',
        'priority',
        'status',
        'status_by',
        'status_at',
        'due_at',
        'metadata',
        'notify_via_email',
    ];

    protected $casts = [
        'priority'          => SupportTicketPriority::class,
        'status'            => SupportTicketStatus::class,
        'metadata'          => 'array',
        'notify_via_email'  => 'boolean',
        'created_at'        => 'datetime:d M Y, g:ia',
        'due_at'            => 'datetime:d M Y, g:ia',
    ];

    protected $appends = ['is_overdue_flag'];

    // ─── Relations ────────────────────────────────────────────────────────────

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitter_id');
    }

    public function assignedAgent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to')
            ->withoutGlobalScope(SchoolScope::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(TicketCategory::class, 'category_id');
    }

    public function replies(): HasMany
    {
        return $this->hasMany(TicketReply::class, 'ticket_id');
    }

    public function publicReplies(): HasMany
    {
        return $this->hasMany(TicketReply::class, 'ticket_id')->where('is_internal', false);
    }

    // ─── Helpers ──────────────────────────────────────────────────────────────

    public function isOverdue(): bool
    {
        return $this->due_at !== null
            && $this->due_at->isPast()
            && $this->status->isOpen();
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    // ─── Accessors ────────────────────────────────────────────────────────────

    protected function isOverdueFlag(): Attribute
    {
        return Attribute::get(fn () => $this->isOverdue());
    }
}
