<?php

namespace App\Models;

use App\Concerns\HasUuids;
use App\Policies\BankAccountPolicy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[UsePolicy(BankAccountPolicy::class)]
class BankAccount extends Model
{
    use HasUuids;

    protected $table = 'bank_accounts';
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function getRouteKeyName(): string { return 'uuid'; }

    // ── Relations ─────────────────────────────────────────────────────────────

    public function owner(): MorphTo
    {
        return $this->morphTo();
    }
}
