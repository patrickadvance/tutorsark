<?php

namespace App\Modules\School\FormManagement\Enums;

enum FormType: string
{
    case CUSTOM = 'custom';
    case SURVEY = 'survey';
    case ADMISSION = 'admission';
    case FEEDBACK = 'feedback';
    case REGISTRATION = 'registration';

    public function label(): string
    {
        return match ($this) {
            self::CUSTOM => 'Custom',
            self::SURVEY => 'Survey',
            self::ADMISSION => 'Admission',
            self::FEEDBACK => 'Feedback',
            self::REGISTRATION => 'Registration',
        };
    }
}
