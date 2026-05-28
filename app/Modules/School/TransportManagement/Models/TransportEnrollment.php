<?php

namespace App\Modules\School\TransportManagement\Models;

use App\Concerns\HasStatusTracking;
use App\Concerns\HasUuids;
use App\Enums\MorphAlias;
use App\Models\User;
use App\Modules\School\PaymentManagement\Models\InvoiceItem;
use App\Modules\School\TransportManagement\Enums\ScheduleType;
use App\Modules\School\TransportManagement\Enums\TransportEnrollmentStatus;
use App\Modules\School\TransportManagement\Policies\TransportEnrollmentPolicy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Stancl\Tenancy\Database\Concerns\BelongsToTenant;

#[UsePolicy(TransportEnrollmentPolicy::class)]
class TransportEnrollment extends Model
{
    use HasFactory, HasUuids, SoftDeletes, BelongsToTenant, HasStatusTracking;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'schedule_type'  => ScheduleType::class,
            'pickup_address' => 'array',
            'amount'         => 'decimal:2',
            'status'         => TransportEnrollmentStatus::class,
            'status_at'      => 'datetime',
            'is_active'      => 'boolean',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(TransportSchedule::class, 'transport_schedule_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function enrolledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'enrolled_by');
    }

    public function invoiceItem(): HasOne
    {
        return $this->hasOne(InvoiceItem::class, 'itemable_id')
            ->where('itemable_type', MorphAlias::TransportEnrollment->value);
    }
}

