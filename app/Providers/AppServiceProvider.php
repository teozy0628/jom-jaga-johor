<?php

namespace App\Providers;

use App\Models\Notification;
use App\Observers\NotificationObserver;
use Illuminate\Support\Facades\URL;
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
        Notification::observe(NotificationObserver::class);

        if (! $this->app->runningInConsole()) {
            $request = request();
            if ($request->header('X-Forwarded-Proto') === 'https' || $request->isSecure()) {
                URL::forceScheme('https');
            }
        }
    }
}
