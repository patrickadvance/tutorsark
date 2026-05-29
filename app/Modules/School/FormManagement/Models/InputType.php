<?php

namespace App\Modules\School\FormManagement\Models;

use App\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class InputType extends Model
{
    use HasFactory, SoftDeletes, HasUuids;

    protected $guarded = [];

    protected $casts = [
        'has_options' => 'boolean',
        'active'      => 'boolean',
        'created_at'  => 'datetime:Y-m-d H:i:s',
        'updated_at'  => 'datetime:Y-m-d H:i:s',
    ];

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function formFields(): HasMany
    {
        return $this->hasMany(FormField::class, 'input_type_id');
    }

    public function scopeActive($query)
    {
        return $query->where('active', true);
    }

    public function scopeBuilderAllowed($query)
    {
        return $query->where('active', true)->where('name', '!=', 'file');
    }
}
