<?php

namespace App\Support\Configuration;

class ConfigurationSection
{
    private string $key;
    private string $label;
    private ?string $description = null;
    private ?string $icon        = null;
    /** @var ConfigurationField[] */
    private array $fields        = [];

    private function __construct(string $key, string $label)
    {
        $this->key   = $key;
        $this->label = $label;
    }

    public static function make(string $key, string $label): static
    {
        return new static($key, $label);
    }

    // ── Fluent setters ────────────────────────────────────────────────────────

    public function description(string $description): static
    {
        $this->description = $description;
        return $this;
    }

    public function icon(string $icon): static
    {
        $this->icon = $icon;
        return $this;
    }

    /** @param  ConfigurationField[]  $fields */
    public function fields(array $fields): static
    {
        $this->fields = $fields;
        return $this;
    }

    // ── Accessors ─────────────────────────────────────────────────────────────

    public function getKey(): string
    {
        return $this->key;
    }

    /** @return ConfigurationField[] */
    public function getFields(): array
    {
        return $this->fields;
    }

    /**
     * Returns a flat validation rule array for all fields in this section.
     *
     * @return array<string, mixed[]>
     */
    public function getValidationRules(): array
    {
        $rules = [];

        foreach ($this->fields as $field) {
            $rules = array_merge($rules, $field->getValidationRules());
        }

        return $rules;
    }

    public function toArray(): array
    {
        return [
            'key'         => $this->key,
            'label'       => $this->label,
            'description' => $this->description,
            'icon'        => $this->icon,
            'fields'      => array_map(fn (ConfigurationField $f) => $f->toArray(), $this->fields),
        ];
    }
}
