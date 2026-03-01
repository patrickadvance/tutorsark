<?php

namespace App\Modules\School\SessionManagement\Models;

use App\Concerns\HasUuids;
use App\Modules\School\ClassManagement\Models\ClassArm;
use App\Modules\School\ClassManagement\Models\ClassRoom;
use App\Modules\School\SessionManagement\Models\AcademicSession;
use App\Modules\School\SessionManagement\Policies\AcademicClassPolicy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Stancl\Tenancy\Database\Concerns\BelongsToTenant;

#[UsePolicy(AcademicClassPolicy::class)]
class AcademicClass extends Model
{
    use HasFactory, SoftDeletes, BelongsToTenant, HasUuids;

    protected $guarded = [];

    protected $casts = [
        'created_at' => 'datetime:Y-m-d H:i:s',
        'updated_at' => 'datetime:Y-m-d H:i:s',
    ];

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    /**
     * The class arm this academic class is based on.
     * @return BelongsTo<ClassArm, AcademicClass>
     */
    public function arm(): BelongsTo
    {
        return $this->belongsTo(ClassArm::class, 'class_arm_id');
    }

    /**
     * The academic session this class belongs to.
     * @return BelongsTo<AcademicSession, AcademicClass>
     */
    public function session(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class, 'academic_session_id');
    }

    /**
     * The classroom assigned to this academic class.
     * @return BelongsTo<ClassRoom, AcademicClass>
     */
    public function classRoom(): BelongsTo
    {
        return $this->belongsTo(ClassRoom::class, 'class_room_id');
    }
}
