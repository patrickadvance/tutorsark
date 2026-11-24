<?php

namespace App\Enums;

/**
 * Sanctum personal access token abilities.
 *
 * Abilities only cap what a token may do; every request is still authorised against
 * the token owner's role permissions in the current school (RBAC). A token without
 * `write` can never mutate data, even if the owner's role would allow it.
 */
enum ApiTokenAbility: string
{
    case READ = 'read';
    case WRITE = 'write';

    public function description(): string
    {
        return match ($this) {
            self::READ => 'Read data you have permission to view',
            self::WRITE => 'Create, update and delete data you have permission to change',
        };
    }

    /**
     * @return list<array{id: string, description: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $ability): array => [
            'id' => $ability->value,
            'description' => $ability->description(),
        ], self::cases());
    }
}
