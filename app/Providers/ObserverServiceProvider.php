<?php

namespace App\Providers;

use App\Models\User;
use App\Observers\UserObserver;
use App\Models\DatabaseNotification;
use Illuminate\Support\ServiceProvider;
use App\Observers\DatabaseNotificationObserver;

class ObserverServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        $this->registerModelObservers();
    }

    /**
     *  Register all observers for each model.
     */
    protected function registerModelObservers(): void
    {
        foreach ($this->modelObservers as $model => $observers) {
            foreach ($observers as $observer) {
                $model::observe($observer);
            }
        }
    }

    /**
     *  This is the array of observers for each model.
     *
     * @var array
     */
    protected $modelObservers = [
        User::class => [
            UserObserver::class,
        ],

        DatabaseNotification::class => [
            DatabaseNotificationObserver::class,
        ],  
    ];
}
