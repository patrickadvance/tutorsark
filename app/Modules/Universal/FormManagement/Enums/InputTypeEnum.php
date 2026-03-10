<?php

namespace App\Modules\Universal\FormManagement\Enums;

enum InputTypeEnum: string
{
    case TEXT = 'text';
    case TEXTAREA = 'textarea';
    case NUMBER = 'number';
    case EMAIL = 'email';
    case TEL = 'tel';
    case URL = 'url';
    case DATE = 'date';
    case TIME = 'time';
    case DATETIME_LOCAL = 'datetime-local';
    case SELECT = 'select';
    case RADIO = 'radio';
    case CHECKBOX = 'checkbox';
    case FILE = 'file';
    case COLOR = 'color';
    case RANGE = 'range';
    case HIDDEN = 'hidden';
    case PASSWORD = 'password';

    public function label(): string
    {
        return match ($this) {
            self::TEXT => 'Text Input',
            self::TEXTAREA => 'Textarea',
            self::NUMBER => 'Number',
            self::EMAIL => 'Email',
            self::TEL => 'Phone',
            self::URL => 'URL',
            self::DATE => 'Date',
            self::TIME => 'Time',
            self::DATETIME_LOCAL => 'Date & Time',
            self::SELECT => 'Dropdown Select',
            self::RADIO => 'Radio Buttons',
            self::CHECKBOX => 'Checkboxes',
            self::FILE => 'File Upload',
            self::COLOR => 'Color Picker',
            self::RANGE => 'Range Slider',
            self::HIDDEN => 'Hidden Field',
            self::PASSWORD => 'Password',
        };
    }

    public function hasOptions(): bool
    {
        return match ($this) {
            self::SELECT, self::RADIO, self::CHECKBOX => true,
            default => false,
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::TEXT => 'Single-line text input',
            self::TEXTAREA => 'Multi-line text input',
            self::NUMBER => 'Numeric input with optional min/max',
            self::EMAIL => 'Email address input with validation',
            self::TEL => 'Phone number input',
            self::URL => 'URL input with validation',
            self::DATE => 'Date picker',
            self::TIME => 'Time picker',
            self::DATETIME_LOCAL => 'Date and time picker',
            self::SELECT => 'Dropdown selection from predefined options',
            self::RADIO => 'Single selection from radio buttons',
            self::CHECKBOX => 'Multiple selection from checkboxes',
            self::FILE => 'File upload field',
            self::COLOR => 'Color selection picker',
            self::RANGE => 'Numeric range slider',
            self::HIDDEN => 'Hidden field not visible to users',
            self::PASSWORD => 'Masked password input',
        };
    }
}
