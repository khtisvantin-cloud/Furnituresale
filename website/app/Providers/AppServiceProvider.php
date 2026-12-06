<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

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
        Paginator::useBootstrapFive();

        RateLimiter::for('login', function (Request $request): Limit {
            $identifier = Str::transliterate(
                Str::lower(trim((string) $request->input('email'))).'|'.$request->ip()
            );

            return Limit::perMinute(10)->by($identifier);
        });

        RateLimiter::for('two-factor', function (Request $request): Limit {
            $userId = (string) ($request->session()->get('auth.two_factor.user_id') ?? 'guest');

            return Limit::perMinute(10)->by($userId.'|'.$request->ip());
        });
    }
}
