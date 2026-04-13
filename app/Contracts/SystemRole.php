<?php

namespace App\Contracts;

interface SystemRole extends \BackedEnum
{
    /**
     * The human-readable display label for the role.
     */
    public function label(): string;

    /**
     * A short description of what this role can do.
     */
    public function description(): string;

    /**
     * Whether this role belongs to the platform (TutorsArk staff).
     * School-scoped roles return false.
     */
    public function isPlatform(): bool;

    /**
     * Get all roles as a name => label array.
     *
     * @return array<string, string>
     */
    public static function toArray(): array;
}
