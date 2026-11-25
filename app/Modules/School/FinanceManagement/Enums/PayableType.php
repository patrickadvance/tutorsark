<?php

namespace App\Modules\School\FinanceManagement\Enums;

use App\Enums\MorphAlias;

enum PayableType: string
{
    case Invoice = 'invoice';

    /** Short label shown in badges and column cells. */
    public function label(): string
    {
        return match ($this) {
            self::Invoice => 'Invoice',
        };
    }

    /** Longer description for detail views. */
    public function description(): string
    {
        return match ($this) {
            self::Invoice => 'Invoice',
        };
    }

    /** Badge colour variant for the UI. */
    public function badgeVariant(): string
    {
        return match ($this) {
            self::Invoice => 'secondary',
        };
    }

    /** Morph alias stored in the payable_type column (matches MorphAlias registration). */
    public function morphClass(): string
    {
        return match ($this) {
            self::Invoice => MorphAlias::Invoice->value,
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
