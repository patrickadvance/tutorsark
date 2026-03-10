<?php

namespace App\Modules\Universal\FormManagement\Models;

use App\Concerns\HasUuids;
use App\Modules\Universal\FormManagement\Policies\FormFieldPolicy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[UsePolicy(FormFieldPolicy::class)]
class FormField extends Model
{
    use HasFactory, SoftDeletes, HasUuids;

    protected $guarded = [];

    protected $casts = [
        'is_required'      => 'boolean',
        'max_length'       => 'integer',
        'options'          => 'array',
        'validation_rules' => 'array',
        'multiple'         => 'boolean',
        'max_files'        => 'integer',
        'max_size'         => 'integer',
        'allowed_types'    => 'array',
        'order'            => 'integer',
        'created_at'       => 'datetime:Y-m-d H:i:s',
        'updated_at'       => 'datetime:Y-m-d H:i:s',
    ];

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function form(): BelongsTo
    {
        return $this->belongsTo(Form::class, 'form_id');
    }

    public function inputType(): BelongsTo
    {
        return $this->belongsTo(InputType::class, 'input_type_id');
    }

    public function responses(): HasMany
    {
        return $this->hasMany(FormResponse::class, 'form_field_id');
    }
}
