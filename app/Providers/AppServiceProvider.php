<?php

namespace App\Providers;

use App\Enums\MorphAlias;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        Relation::morphMap(MorphAlias::toMap());
    }
}
