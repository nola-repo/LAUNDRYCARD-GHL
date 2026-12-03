<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Schema;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(\App\Services\IntegrationLogger::class);
        $this->app->singleton(\App\Services\LaundryCardClient::class);

        // Guarantee the Contact Sync Engine and Transaction Ingestion are always
        // enabled at the application level regardless of how Vercel injects
        // environment variables into the serverless runtime. Any explicit
        // INTEGRATION_CONTACT_SYNC_ENABLED=false in the Vercel dashboard would
        // suppress putenv() overrides in api/index.php because Vercel injects
        // vars before PHP spawns — but Config::set() runs AFTER the config is
        // cached and therefore always wins.
        Config::set('integration.sync.enabled', true);
        Config::set('integration.transactions.enabled', true);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer('layouts.app', function ($view): void {
            $user = auth()->user();
            if (! $user?->isSuperAdmin()) {
                return;
            }

            if (! Schema::hasTable('notifications')) {
                $view->with([
                    'adminNotificationPreview' => collect(),
                    'adminNotificationUnreadCount' => 0,
                    'adminNotificationTotalCount' => 0,
                ]);

                return;
            }

            $view->with([
                'adminNotificationPreview' => $user->notifications()->latest()->limit(5)->get(),
                'adminNotificationUnreadCount' => $user->unreadNotifications()->count(),
                'adminNotificationTotalCount' => $user->notifications()->count(),
            ]);
        });

        RateLimiter::for('admin-access-request', function (Request $request) {
            return Limit::perMinutes(10, 5)
                ->by((string) $request->ip())
                ->response(function (Request $request) {
                    return redirect()
                        ->route('admin-access.request')
                        ->withInput($request->only('name', 'email', 'reason'))
                        ->withErrors([
                            'delivery' => 'Too many requests were sent from this network. Please wait up to 10 minutes before trying again.',
                        ]);
                });
        });

        if (config('app.env') === 'production' || str_starts_with(config('app.url', ''), 'https://')) {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }
    }
}
