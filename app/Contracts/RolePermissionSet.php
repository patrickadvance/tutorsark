<?php

namespace App\Contracts;

interface RolePermissionSet
{
    /**
     * Return the permission enum cases that this role should have by default.
     *
     * @return list<\BackedEnum>
     */
    public function permissions(): array;
}
