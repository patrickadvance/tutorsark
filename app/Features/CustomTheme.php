<?php

namespace App\Features;

use App\Models\School;
use Illuminate\Support\Carbon;
use Illuminate\Support\Lottery;
use Illuminate\Support\Facades\Config;

class CustomTheme
{
    /**
     * The stored name of the feature.
     *
     * @var string
     */
    public $name = 'custom-theme';

    /**
     * Run an always-in-memory check before the stored value is retrieved.
     */
    public function before(School|null $school): mixed
    {
        if (Carbon::parse(Config::get('features.custom-theme.rollout-date'))->isPast()) {
            return true;
        }

        return null;
    }

    /**
     * Resolve the feature's initial value.
     */
    public function resolve(School|null $school): mixed
    {
        return Lottery::odds(40, 100);
    }
}
