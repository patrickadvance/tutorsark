<?php

namespace App\Modules\School\HostelManagement\Models;

use App\Concerns\HasStatusTracking;
use App\Concerns\HasUuids;
use App\Models\User;
use App\Modules\School\HostelManagement\Enums\HostelGender;
use App\Modules\School\HostelManagement\Enums\HostelStatus;
use App\Modules\School\HostelManagement\Policies\HostelPolicy;
use Database\Factories\HostelFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Stancl\Tenancy\Database\Concerns\BelongsToTenant;

#[UsePolicy(HostelPolicy::class)]
class Hostel extends Model
{
    use BelongsToTenant, HasFactory, HasStatusTracking, HasUuids, SoftDeletes;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'capacity' => 'integer',
            'gender' => HostelGender::class,
            'status' => HostelStatus::class,
            'status_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    protected static function newFactory(): HostelFactory
    {
        return HostelFactory::new();
    }

    public function rooms(): HasMany
    {
        return $this->hasMany(HostelRoom::class);
    }

    public function warden(): BelongsTo
    {
        return $this->belongsTo(User::class, 'warden_id');
    }
}
