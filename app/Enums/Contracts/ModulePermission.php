<?php

namespace App\Enums\Contracts;

use App\Enums\ModuleEnum;

interface ModulePermission extends \BackedEnum
{
    public function description(): string;

    public function module(): ModuleEnum;

    public function isDefault(): bool;

    public function isPlatform(): bool;
}
