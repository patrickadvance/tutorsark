<?php

namespace App\Enums;

enum RoleGrantMode: string
{
    case Direct = 'direct';
    case Appointment = 'appointment';
    case Hybrid = 'hybrid';

    public function label(): string
    {
        return match ($this) {
            self::Direct => 'Direct',
            self::Appointment => 'Appointment',
            self::Hybrid => 'Hybrid',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Direct => 'Assigned directly to a user by an administrator.',
            self::Appointment => 'Granted only through a formal appointment to a specific context (e.g. HOD of a department).',
            self::Hybrid => 'Can be assigned directly or through an appointment.',
        };
    }
}
