<?php

namespace App\Modules\School\ClassManagement\Models;

use App\Concerns\HasUuids;
use App\Modules\School\ClassManagement\Policies\SchoolClassPolicy;
use Database\Factories\SchoolClassFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Stancl\Tenancy\Database\Concerns\BelongsToTenant;

#[UsePolicy(SchoolClassPolicy::class)]
class SchoolClass extends Model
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
        'level' => 'integer',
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
     * Generate the code for a school class from its division and level.
     */
    public static function generateCode(Division $division, int $level): string
    {
        return strtoupper($division->code).'-'.$level;
    }

    /**
     * The division this class belongs to.
     *
     * @return BelongsTo<Division, SchoolClass>
     */
    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class, 'division_id');
    }

    /**
     * The arms (sections) that belong to this class.
     *
     * @return HasMany<ClassArm>
     */
    public function arms(): HasMany
    {
        return $this->hasMany(ClassArm::class, 'school_class_id')->orderBy('name');
    }

    protected static function newFactory(): SchoolClassFactory
    {
        return SchoolClassFactory::new();
    }
}
