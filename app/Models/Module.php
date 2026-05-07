<?php

namespace App\Models;

use App\Concerns\HasUuids;
use App\Models\Permission;
use App\Models\Plan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Module extends Model
{
    /** @use HasFactory<\Database\Factories\ModuleFactory> */
    use HasFactory, HasUuids, SoftDeletes;

    /**
     * The attributes that are not mass assignable.
     *
     * @var array
     */
    protected $guarded = [];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'context' => 'array',
        'active' => 'boolean',
    ];

    /**
     * The relations to eager load on every query.
     *
     * @var array
     */
    protected $with = [];

    /**
     * Get all permissions related to this category.
     */
    public function permissions()
    {
        return $this->morphedByMany(Permission::class,'modulable')->withTimestamps();
    }

    /**
     * Get all plans that include this module.
     */
    public function plans()
    {
        return $this->morphedByMany(Plan::class, 'modulable')->withTimestamps();
    }

    /**
     * Get the parent module of this module.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo<Module, Module>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Module::class, 'parent_id');
    }

    /**
     * Get the submodules of this module.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany<Module, Module>
     */
    public function sub_modules(): HasMany
    {
        return $this->hasMany(Module::class, 'parent_id');
    }

    /**
     * Scope a query to only include main modules.
     */
    public function scopeMain($query)
    {
        return $query->where('parent_id', null);
    }

    /**
     * Scope a query to only include active modules.
     */
    public function scopeActive($query)
    {
        return $query->where('active', true);
    }

    /**
     * Scope a query to only include inactive modules.
     */
    public function scopeInactive($query)
    {
        return $query->where('active', false);
    }

    /**
     * Scope a query to only include modules with a specific parent ID.
     */
    public function scopeWithParentId($query, $parentId)
    {
        return $query->where('parent_id', $parentId);
    }
}
