<?php

namespace App\Providers;

use App\Models\DatabaseNotification;
use App\Observers\DatabaseNotificationObserver;
use Illuminate\Support\ServiceProvider;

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

        DatabaseNotification::class => [
            DatabaseNotificationObserver::class,
        ], 
    ];
}
