<?php

namespace Rajucs\ConsentLedger;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Rajucs\ConsentLedger\Console\VerifyCommand;

class ConsentServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/consent.php', 'consent');

        // One per request, so a choice made in a request is visible to the rest of it.
        $this->app->scoped(Consent::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        RateLimiter::for('consent-ledger', fn (Request $request) => Limit::perMinute((int) config('consent.rate_limit'))
            ->by((string) $request->ip()));

        $this->loadViewsFrom(__DIR__.'/../resources/views', 'consent');
        $this->loadTranslationsFrom(__DIR__.'/../resources/lang', 'consent');
        Blade::anonymousComponentPath(__DIR__.'/../resources/views/components', 'consent');

        $this->loadRoutesFrom(__DIR__.'/../routes/consent.php');

        // JavaScript has to read this cookie.
        EncryptCookies::except((string) config('consent.cookie.name'));

        if ($this->app->runningInConsole()) {
            $this->commands([VerifyCommand::class]);

            $this->publishes([
                __DIR__.'/../config/consent.php' => config_path('consent.php'),
            ], 'consent-config');

            $this->publishes([
                __DIR__.'/../resources/views' => resource_path('views/vendor/consent'),
            ], 'consent-views');

            $this->publishes([
                __DIR__.'/../resources/lang' => $this->app->langPath('vendor/consent'),
            ], 'consent-lang');
        }
    }
}
