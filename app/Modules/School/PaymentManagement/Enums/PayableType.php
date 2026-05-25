<?php

namespace App\Modules\School\PaymentManagement\Enums;

use App\Enums\MorphAlias;

enum PayableType: string
{
    case FeeInvoice           = 'fee_invoice';
    case AdmissionApplication = 'admission_application';
    case TransportInvoice     = 'transport_invoice';

    /** Short label shown in badges and column cells. */
    public function label(): string
    {
        return match ($this) {
            self::FeeInvoice           => 'School Fee',
            self::AdmissionApplication => 'Admission',
            self::TransportInvoice     => 'Transport',
        };
    }

    /** Longer description for detail views. */
    public function description(): string
    {
        return match ($this) {
            self::FeeInvoice           => 'School Fee Invoice',
            self::AdmissionApplication => 'Admission Application',
            self::TransportInvoice     => 'Transport Invoice',
        };
    }

    /** Badge colour variant for the UI. */
    public function badgeVariant(): string
    {
        return match ($this) {
            self::FeeInvoice           => 'secondary',
            self::AdmissionApplication => 'info',
            self::TransportInvoice     => 'outline',
        };
    }

    /** Morph alias stored in the payable_type column (matches MorphAlias registration). */
    public function morphClass(): string
    {
        return match ($this) {
            self::FeeInvoice           => MorphAlias::FeeInvoice->value,
            self::AdmissionApplication => MorphAlias::AdmissionApplication->value,
            self::TransportInvoice     => MorphAlias::TransportInvoice->value,
        };
    }

    /**
     * Resolve from the raw alias stored in payable_type.
     * Returns null when the value is unknown / not yet registered.
     */
    public static function fromMorphClass(string $class): ?self
    {
        return self::tryFrom($class);
    }
}
