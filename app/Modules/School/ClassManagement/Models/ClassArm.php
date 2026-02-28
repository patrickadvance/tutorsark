<?php

namespace App\Modules\School\ClassManagement\Models;

use App\Concerns\HasUuids;
use App\Modules\School\ClassManagement\Policies\ClassArmPolicy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Stancl\Tenancy\Database\Concerns\BelongsToTenant;

#[UsePolicy(ClassArmPolicy::class)]
class ClassArm extends Model
{
    use HasFactory, SoftDeletes, BelongsToTenant, HasUuids;

    /**
     * The attributes that are mass assignable.
     * @var array
     */
    protected $guarded = [];

    /**
     * The attributes that should be cast to native types.
     * @var array
     */
    protected $casts = [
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
     * Generate the code for a class arm from its parent class and arm name.
     */
    public static function generateCode(SchoolClass $schoolClass, string $name): string
    {
        $initial = strtoupper(substr(trim($name), 0, 1));
        return $schoolClass->code . $initial;
    }

    /**
     * The school class this arm belongs to.
     * @return BelongsTo<SchoolClass, ClassArm>
     */
    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'school_class_id');
    }

    /**
     * The classroom assigned to this arm.
     * @return BelongsTo<ClassRoom, ClassArm>
     */
    public function classRoom(): BelongsTo
    {
        return $this->belongsTo(ClassRoom::class, 'class_room_id');
    }
}

