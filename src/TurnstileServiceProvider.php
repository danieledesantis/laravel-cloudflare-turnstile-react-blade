<?php

namespace DanieleDeSantis\LaravelTurnstile;

use DanieleDeSantis\LaravelTurnstile\Http\Middleware\VerifyTurnstile;
use DanieleDeSantis\LaravelTurnstile\Services\TurnstileService;
use DanieleDeSantis\LaravelTurnstile\View\Components\TurnstileWidget;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

class TurnstileServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__.'/../config/turnstile.php', 'turnstile'
        );

        $this->app->singleton('turnstile', function ($app) {
            return new TurnstileService;
        });

        $this->app->alias('turnstile', TurnstileService::class);
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // Publish configuration
        $this->publishes([
            __DIR__.'/../config/turnstile.php' => config_path('turnstile.php'),
        ], 'turnstile-config');

        // Publish views
        $this->publishes([
            __DIR__.'/../resources/views' => resource_path('views/vendor/turnstile'),
        ], 'turnstile-views');

        // Publish React/TypeScript components
        $this->publishes([
            __DIR__.'/../resources/js' => resource_path('js/Components/Turnstile'),
        ], 'turnstile-components');

        // Load views
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'turnstile');

        // Register Blade components
        Blade::component('turnstile', TurnstileWidget::class);

        // Register middleware
        $this->app['router']->aliasMiddleware('turnstile', VerifyTurnstile::class);

        // Share site key with all views
        view()->share('turnstileSiteKey', config('turnstile.sitekey'));
    }
}
