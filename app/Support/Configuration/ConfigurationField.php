<?php

namespace App\Support\Configuration;

use App\Enums\InputTypeEnum;

class ConfigurationField
{
    private string $name;
    private ?string $label          = null;
    private ?string $description    = null;
    private ?string $placeholder    = null;
    private InputTypeEnum $type = InputTypeEnum::TEXT;
    private mixed $defaultValue     = null;
    private bool $isRequired        = false;
    private ?int $maxLength         = null;
    private ?array $fieldOptions    = null;
    private ?array $validationRules = null;
    private ?array $itemRules       = null;
    private bool $multiple          = false;
    private ?int $maxFiles          = null;
    private ?int $maxSize           = null;
    private ?array $allowedTypes    = null;
    private int $order              = 0;
    /** @var self[] */
    private array $children         = [];

    private function __construct(string $name)
    {
        $this->name = $name;
    }

    public static function make(string $name): static
    {
        return new static($name);
    }

    // ── Fluent setters ────────────────────────────────────────────────────────

    public function label(string $label): static
    {
        $this->label = $label;
        return $this;
    }

    public function description(string $description): static
    {
        $this->description = $description;
        return $this;
    }

    public function placeholder(string $placeholder): static
    {
        $this->placeholder = $placeholder;
        return $this;
    }

    public function type(InputTypeEnum $type): static
    {
        $this->type = $type;
        return $this;
    }

    public function default(mixed $value): static
    {
        $this->defaultValue = $value;
        return $this;
    }

    public function required(bool $required = true): static
    {
        $this->isRequired = $required;
        return $this;
    }

    public function maxLength(int $maxLength): static
    {
        $this->maxLength = $maxLength;
        return $this;
    }

    public function options(array $options): static
    {
        $this->fieldOptions = $options;
        return $this;
    }

    public function rules(array $rules): static
    {
        $this->validationRules = $rules;
        return $this;
    }

    /** Validation rules applied to every item when this field holds an array (generates a `field.*` rule). */
    public function itemRules(array $rules): static
    {
        $this->itemRules = $rules;
        return $this;
    }

    public function multiple(bool $multiple = true): static
    {
        $this->multiple = $multiple;
        return $this;
    }

    public function maxFiles(int $maxFiles): static
    {
        $this->maxFiles = $maxFiles;
        return $this;
    }

    public function maxSize(int $maxSize): static
    {
        $this->maxSize = $maxSize;
        return $this;
    }

    public function allowedTypes(array $allowedTypes): static
    {
        $this->allowedTypes = $allowedTypes;
        return $this;
    }

    public function order(int $order): static
    {
        $this->order = $order;
        return $this;
    }

    /** @param  self[]  $children */
    public function children(array $children): static
    {
        $this->children = $children;
        return $this;
    }

    // ── Accessors ─────────────────────────────────────────────────────────────

    public function getName(): string
    {
        return $this->name;
    }

    public function getType(): InputTypeEnum
    {
        return $this->type;
    }

    public function getDefaultValue(): mixed
    {
        return $this->defaultValue;
    }

    /** @return self[] */
    public function getChildren(): array
    {
        return $this->children;
    }

    /**
     * Build the flat validation rule array for this field (and its children).
     *
     * @param  string  $prefix  dot-notation prefix, e.g. "" or "features."
     * @return array<string, mixed[]>
     */
    public function getValidationRules(string $prefix = ''): array
    {
        $rules = [];
        $key   = $prefix . $this->name;

        if (!empty($this->children)) {
            foreach ($this->children as $child) {
                $rules = array_merge($rules, $child->getValidationRules($key . '.'));
            }
            return $rules;
        }

        $fieldRules = $this->validationRules ?? [];

        if ($this->isRequired) {
            array_unshift($fieldRules, 'required');
        } else {
            array_unshift($fieldRules, 'nullable');
        }

        $rules[$key] = $fieldRules;

        if ($this->itemRules !== null) {
            $rules[$key . '.*'] = $this->itemRules;
        }

        return $rules;
    }

    public function toArray(): array
    {
        $data = [
            'name'             => $this->name,
            'label'            => $this->label,
            'type'             => $this->type->value,
            'description'      => $this->description,
            'placeholder'      => $this->placeholder,
            'default_value'    => $this->defaultValue,
            'is_required'      => $this->isRequired,
            'max_length'       => $this->maxLength,
            'multiple'         => $this->multiple,
            'max_files'        => $this->maxFiles,
            'max_size'         => $this->maxSize,
            'allowed_types'    => $this->allowedTypes,
            'order'            => $this->order,
            'validation_rules' => $this->validationRules,
        ];

        if ($this->fieldOptions !== null) {
            $data['options'] = $this->fieldOptions;
        }

        if ( ! empty($this->children)) {
            $data['children'] = array_map(fn (self $c) => $c->toArray(), $this->children);
        }

        return $data;
    }
}
