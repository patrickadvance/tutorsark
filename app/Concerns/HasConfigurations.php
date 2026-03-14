<?php

namespace App\Concerns;

use App\Models\Configuration;
use Illuminate\Database\Eloquent\Relations\MorphMany;

trait HasConfigurations
{
    public function configurations(): MorphMany
    {
        return $this->morphMany(Configuration::class, 'configurable');
    }

    public function getConfiguration(string $key, mixed $default = null): mixed
    {
        $config = $this->configurations()->where('key', $key)->first();

        return $config ? $config->value : $default;
    }

    public function setConfiguration(string $key, mixed $value): void
    {
        $this->configurations()->updateOrCreate(
            ['key' => $key],
            ['value' => $value]
        );
    }

    /**
     * Get multiple configuration values keyed by name.
     *
     * @param  string[]  $keys
     * @return array<string, mixed>
     */
    public function getConfigurations(array $keys): array
    {
        $rows = $this->configurations()
            ->whereIn('key', $keys)
            ->pluck('value', 'key')
            ->all();

        return array_merge(
            array_fill_keys($keys, null),
            $rows
        );
    }

    /**
     * Persist multiple configuration values.
     *
     * @param  array<string, mixed>  $data  Keyed by config key.
     */
    public function setConfigurations(array $data): void
    {
        foreach ($data as $key => $value) {
            $this->setConfiguration($key, $value);
        }
    }
}
