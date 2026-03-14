<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Configuration extends Model
{
    /** @use HasFactory<\Database\Factories\ConfigurationFactory> */
    use HasFactory;

    protected $fillable = [
        'configurable_type',
        'configurable_id',
        'key',
        'value',
    ];

    protected $casts = [
        'value' => 'json',
    ];

    public function configurable(): MorphTo
    {
        return $this->morphTo();
    }
}
