<?php

namespace App\Modules\School\ClassManagement\Models;

use App\Concerns\HasUuids;
use App\Models\User;
use App\Modules\School\SessionManagement\Models\AcademicSession;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Stancl\Tenancy\Database\Concerns\BelongsToTenant;

class DivisionHead extends Model
{
    use BelongsToTenant, HasUuids, SoftDeletes;

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    protected $table = 'division_heads';

    protected $guarded = [];

    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class, 'academic_session_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
