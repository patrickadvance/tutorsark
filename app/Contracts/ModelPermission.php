<?php

namespace App\Contracts;

use App\Enums\ModuleEnum;

interface ModelPermission extends \BackedEnum
{
    public function description(): string;

    public function module(): ?ModuleEnum;

    public function isDefault(): bool;

    public function isPlatform(): bool;
}
