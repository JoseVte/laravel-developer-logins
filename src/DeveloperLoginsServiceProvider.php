<?php

namespace Josrom\LaravelDeveloperLogins;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Josrom\LaravelDeveloperLogins\Http\Controllers\DeveloperLoginsController;
use Josrom\LaravelDeveloperLogins\View\Components\LoginButtons;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class DeveloperLoginsServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package
            ->name('laravel-developer-logins')
            ->hasConfigFile()
            ->hasViews()
            ->hasTranslations();
    }

    public function packageRegistered(): void
    {
        $this->app->singleton(DeveloperLogins::class, function ($app) {
            return new DeveloperLogins;
        });
    }

    public function packageBooted(): void
    {
        $this->registerRoutes();
        $this->registerBladeComponents();
        $this->shareWithInertia();
    }

    protected function registerRoutes(): void
    {
        if (! config('developer-logins.enabled', false)) {
            return;
        }

        Route::middleware(config('developer-logins.middleware', ['web']))
            ->group(function () {
                Route::post('/developer-logins/login-as', DeveloperLoginsController::class)
                    ->name('developer-logins.login-as');
            });
    }

    protected function registerBladeComponents(): void
    {
        Blade::component('developer-logins::login-buttons', LoginButtons::class);
    }

    protected function shareWithInertia(): void
    {
        if (! config('developer-logins.enabled', false)) {
            return;
        }

        if (! class_exists(Inertia::class)) {
            return;
        }

        Inertia::share([
            'developerLogins' => fn () => app(DeveloperLogins::class)->getUsers(),
        ]);
    }
}
