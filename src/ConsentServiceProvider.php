<?php

namespace Rajucs\ConsentLedger;

use Illuminate\Cookie\Middleware\EncryptCookies;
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

        // JavaScript has to read this cookie.
        EncryptCookies::except((string) config('consent.cookie.name'));

        if ($this->app->runningInConsole()) {
            $this->commands([VerifyCommand::class]);

            $this->publishes([
                __DIR__.'/../config/consent.php' => config_path('consent.php'),
            ], 'consent-config');
        }
    }
}
