<?php

namespace App\Modules\School\ClassManagement\Models;

use App\Concerns\HasUuids;
use App\Models\User;
use App\Modules\School\ClassManagement\Policies\DivisionPolicy;
use App\Observers\DivisionObserver;
use Database\Factories\DivisionFactory;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;
use Stancl\Tenancy\Database\Concerns\BelongsToTenant;

#[UsePolicy(DivisionPolicy::class)]
#[ObservedBy(DivisionObserver::class)]
class Division extends Model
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
        'order' => 'integer',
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
     * The current active Division Head.
     */
    public function divisionHead(): BelongsTo
    {
        return $this->belongsTo(User::class, 'division_head_id');
    }

    /**
     * The classes that belong to this division.
     *
     * @return HasMany<SchoolClass>
     */
    public function classes(): HasMany
    {
        return $this->hasMany(SchoolClass::class, 'division_id')->orderBy('level');
    }

    /**
     * The arms that belong to this division through its classes.
     *
     * @return HasManyThrough<ClassArm, SchoolClass, Division>
     */
    public function arms(): HasManyThrough
    {
        return $this->hasManyThrough(ClassArm::class, SchoolClass::class, 'division_id', 'school_class_id');
    }

    protected static function newFactory(): DivisionFactory
    {
        return DivisionFactory::new();
    }
}
