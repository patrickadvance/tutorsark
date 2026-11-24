<?php

use App\Providers\AppServiceProvider;
use App\Providers\FeatureServiceProvider;
use App\Providers\FolioServiceProvider;
use App\Providers\FortifyServiceProvider;
use App\Providers\GateServiceProvider;
use App\Providers\ObserverServiceProvider;
use App\Providers\PulseServiceProvider;
use App\Providers\TelescopeServiceProvider;
use App\Providers\TenancyServiceProvider;

return [
    AppServiceProvider::class,
    FeatureServiceProvider::class,
    FolioServiceProvider::class,
    FortifyServiceProvider::class,
    GateServiceProvider::class,
    ObserverServiceProvider::class,
    PulseServiceProvider::class,
    TelescopeServiceProvider::class,
    TenancyServiceProvider::class,
];
