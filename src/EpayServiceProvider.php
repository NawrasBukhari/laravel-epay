<?php

namespace NawrasBukhari\Epay;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;
use NawrasBukhari\Epay\View\Components\EpayButton;

class EpayServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     *
     * @return void
     */
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/epay.php', 'epay');
    }

    /**
     * Bootstrap services.
     *
     * @return void
     */
    public function boot(): void
    {
        // Publish configuration
        $this->publishes([
            __DIR__ . '/../config/epay.php' => config_path('epay.php'),
        ], 'epay-config');

        // Publish migrations
        $this->publishes([
            __DIR__ . '/../database/migrations' => database_path('migrations'),
        ], 'epay-migrations');

        // Publish views
        $this->publishes([
            __DIR__ . '/../resources/views' => resource_path('views/vendor/epay'),
        ], 'epay-views');

        // Publish JavaScript assets
        $this->publishes([
            __DIR__ . '/../resources/js' => public_path('vendor/epay'),
        ], 'epay-assets');

        // Load routes
        $this->loadRoutes();

        // Load views
        $this->loadViewsFrom(__DIR__ . '/../resources/views', 'epay');

        // <x-epay-button>
        Blade::component('epay-button', EpayButton::class);
    }

    /**
     * Load package routes.
     *
     * @return void
     */
    protected function loadRoutes(): void
    {
        if (file_exists(__DIR__ . '/../routes/epay.php')) {
            $this->loadRoutesFrom(__DIR__ . '/../routes/epay.php');
        }
    }
}
