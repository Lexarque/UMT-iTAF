<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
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
        RateLimiter::for('ai-insight', function (Request $request): Limit {
            $perMinute = max(1, (int) config('services.ai.per_user_per_minute', 5));
            $key = $request->user()?->getAuthIdentifier() !== null
                ? 'user:'.$request->user()->getAuthIdentifier()
                : 'ip:'.($request->ip() ?? 'unknown');

            return Limit::perMinute($perMinute)->by($key);
        });
    }
}
