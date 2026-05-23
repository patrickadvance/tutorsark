<?php

namespace App\Modules\School\TransportManagement\Models;

use App\Modules\School\TransportManagement\Enums\ScheduleType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransportSchedulePrice extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'schedule_type' => ScheduleType::class,
            'amount'        => 'decimal:2',
            'is_active'     => 'boolean',
        ];
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(TransportSchedule::class, 'transport_schedule_id');
    }
}
