<?php

namespace App\Providers;

use App\Models\InstitutionSetting;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (
            ! $this->app->runningUnitTests()
            && (
                str_starts_with((string) config('app.url'), 'https://')
                || request()->header('X-Forwarded-Proto') === 'https'
            )
        ) {
            URL::forceScheme('https');
        }

        View::composer('*', function ($view): void {
            if (! array_key_exists('institution', $view->getData())) {
                $view->with('institution', InstitutionSetting::current());
            }
        });
    }
}
