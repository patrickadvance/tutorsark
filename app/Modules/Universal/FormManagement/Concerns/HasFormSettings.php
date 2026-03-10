<?php

namespace App\Modules\Universal\FormManagement\Concerns;

trait HasFormSettings
{
    /**
     * Get the available form settings with their configuration.
     * 
     * @return array
     */
    public static function getAvailableSettings(): array
    {
        return [
            'success_message' => [
                'label' => 'Success Message',
                'description' => 'Custom message shown after successful submission',
                'type' => 'textarea',
                'default' => 'Thank you for your submission. We will review it and get back to you soon.',
                'validation' => 'nullable|string|max:1000',
            ],
            'redirect_url' => [
                'label' => 'Redirect URL',
                'description' => 'URL to redirect users after successful submission',
                'type' => 'url',
                'default' => null,
                'validation' => 'nullable|url',
            ],

            'priority_level' => [
                'label' => 'Form Priority Level',
                'description' => 'Priority level for processing submissions',
                'type' => 'select',
                'default' => 'normal',
                'options' => [
                    'low' => 'Low Priority',
                    'normal' => 'Normal Priority',
                    'high' => 'High Priority',
                    'urgent' => 'Urgent',
                ],
                'validation' => 'nullable|string|in:low,normal,high,urgent',
            ],
        ];
    }

    /**
     * Get the setting keys only.
     * 
     * @return array
     */
    public static function getSettingKeys(): array
    {
        return array_keys(static::getAvailableSettings());
    }

    /**
     * Get a specific setting configuration.
     * 
     * @param string $key
     * @return array|null
     */
    public static function getSettingConfig(string $key): ?array
    {
        $settings = static::getAvailableSettings();
        return $settings[$key] ?? null;
    }

    /**
     * Get the default value for a setting.
     * 
     * @param string $key
     * @return mixed
     */
    public static function getSettingDefault(string $key): mixed
    {
        $config = static::getSettingConfig($key);
        return $config['default'] ?? null;
    }

    /**
     * Get the validation rules for all settings.
     * 
     * @return array
     */
    public static function getSettingsValidationRules(): array
    {
        $rules = [];
        foreach (static::getAvailableSettings() as $key => $config) {
            $rules["settings.{$key}"] = $config['validation'];
        }
        return $rules;
    }

    /**
     * Get a setting value with fallback to default.
     * 
     * @param string $key
     * @return mixed
     */
    public function getSetting(string $key): mixed
    {
        return $this->settings[$key] ?? static::getSettingDefault($key);
    }

    /**
     * Set a setting value.
     * 
     * @param string $key
     * @param mixed $value
     * @return void
     */
    public function setSetting(string $key, mixed $value): void
    {
        $settings = $this->settings ?? [];
        $settings[$key] = $value;
        $this->settings = $settings;
    }

    /**
     * Check if a setting has options (is a select type).
     * 
     * @param string $key
     * @return bool
     */
    public static function hasSettingOptions(string $key): bool
    {
        $config = static::getSettingConfig($key);
        return isset($config['options']) && is_array($config['options']);
    }

    /**
     * Get options for a specific setting.
     * 
     * @param string $key
     * @return array
     */
    public static function getSettingOptions(string $key): array
    {
        $config = static::getSettingConfig($key);
        return $config['options'] ?? [];
    }

    /**
     * Get all settings that have options.
     * 
     * @return array
     */
    public static function getSettingsWithOptions(): array
    {
        return array_filter(static::getAvailableSettings(), function ($config) {
            return isset($config['options']) && is_array($config['options']);
        });
    }

    /**
     * Validate a setting value against its configuration.
     * 
     * @param string $key
     * @param mixed $value
     * @return bool
     */
    public static function isValidSettingValue(string $key, mixed $value): bool
    {
        $config = static::getSettingConfig($key);
        
        if (!$config) {
            return false;
        }

        // If it's a select type with options, check if value is in options
        if (isset($config['options']) && is_array($config['options'])) {
            return array_key_exists($value, $config['options']);
        }

        // For other types, you could add more specific validation here
        return true;
    }

    /**
     * Get formatted display value for a setting.
     * 
     * @param string $key
     * @param mixed $value
     * @return string
     */
    public function getFormattedSettingValue(string $key, mixed $value = null): string
    {
        $value = $value ?? $this->getSetting($key);
        $config = static::getSettingConfig($key);

        if (!$config) {
            return (string) $value;
        }

        // If it's a select with options, return the option label
        if (isset($config['options']) && is_array($config['options'])) {
            return $config['options'][$value] ?? (string) $value;
        }

        // For boolean values
        if ($config['type'] === 'boolean') {
            return $value ? 'Yes' : 'No';
        }

        return (string) $value;
    }
}
