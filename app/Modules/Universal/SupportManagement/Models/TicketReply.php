<?php

namespace App\Modules\Universal\SupportManagement\Models;

use App\Concerns\HasDocuments;
use App\Concerns\HasUuids;
use App\Models\User;
use App\Modules\Universal\SupportManagement\Policies\TicketReplyPolicy;
use Database\Factories\TicketReplyFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[UsePolicy(TicketReplyPolicy::class)]
#[UseFactory(TicketReplyFactory::class)]
class TicketReply extends Model
{
    use HasFactory, HasDocuments, HasUuids, SoftDeletes;

    protected $fillable = [
        'ticket_id',
        'user_id',
        'body',
        'is_internal',
    ];

    protected $casts = [
        'is_internal' => 'boolean',
        'created_at'  => 'datetime:d M Y, g:ia',
    ];

    // ─── Relations ────────────────────────────────────────────────────────────

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(SupportTicket::class, 'ticket_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }
}
