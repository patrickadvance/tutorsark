<?php

namespace App\Modules\School\PaymentManagement\Enums;

use App\Modules\School\AdmissionManagement\Models\AdmissionApplication;
use App\Modules\School\FeesManagement\Models\FeeInvoice;

enum PayableType: string
{
    case FeeInvoice           = 'fee_invoice';
    case AdmissionApplication = 'admission_application';

    /** Short label shown in badges and column cells. */
    public function label(): string
    {
        return match ($this) {
            self::FeeInvoice           => 'School Fee',
            self::AdmissionApplication => 'Admission',
        };
    }

    /** Longer description for detail views. */
    public function description(): string
    {
        return match ($this) {
            self::FeeInvoice           => 'School Fee Invoice',
            self::AdmissionApplication => 'Admission Application',
        };
    }

    /** Badge colour variant for the UI. */
    public function badgeVariant(): string
    {
        return match ($this) {
            self::FeeInvoice           => 'secondary',
            self::AdmissionApplication => 'info',
        };
    }

    /** Eloquent FQCN stored in the payable_type morph column. */
    public function morphClass(): string
    {
        return match ($this) {
            self::FeeInvoice           => FeeInvoice::class,
            self::AdmissionApplication => AdmissionApplication::class,
        };
    }

    /**
     * Resolve from the raw FQCN stored in payable_type.
     * Returns null when the class is unknown / not yet registered.
     */
    public static function fromMorphClass(string $class): ?self
    {
        foreach (self::cases() as $case) {
            if ($case->morphClass() === $class) {
                return $case;
            }
        }

        return null;
    }
}
