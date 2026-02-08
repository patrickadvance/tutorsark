<?php

namespace App\Models\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class RoleScope implements Scope
{
    /**
     * The role names to filter by.
     *
     * @var array<string>
     */
    protected array $roles; 

    /**
     * Create a new scope instance.
     *
     * @param string|array<string> $roles
     */
    public function __construct(string|array $roles)
    {
        $this->roles = is_array($roles) ? $roles : [$roles];
    }

    /**
     * Apply the scope to a given Eloquent query builder.
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $builder
     * @param  \Illuminate\Database\Eloquent\Model  $model
     * @return void
     */
    public function apply(Builder $builder, Model $model): void
    {
        $builder->whereHas('roles', function (Builder $query) {
            $query->whereIn('name', $this->roles);
        });
    }
}
