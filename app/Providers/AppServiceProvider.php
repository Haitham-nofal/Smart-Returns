<?php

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
        $this->app->bind(
            \App\Repositories\Contracts\RefundRepositoryInterface::class,
            \App\Repositories\Eloquent\RefundRepository::class
        );

        $this->app->bind(
            \App\Repositories\Contracts\ExchangeRequestRepositoryInterface::class,
            \App\Repositories\Eloquent\ExchangeRequestRepository::class
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        \Illuminate\Support\Facades\Gate::policy(
            \App\Models\Refund::class,
            \App\Policies\RefundPolicy::class
        );
  RateLimiter::for('login', function (Request $request) {
        return Limit::perMinute(5)
            ->by(strtolower($request->input('email', '')));
    });

    RateLimiter::for('2fa', function (Request $request) {
        return Limit::perMinute(5)
            ->by($request->ip());
    });

    RateLimiter::for('refresh', function (Request $request) {
        return Limit::perMinute(10)
            ->by($request->ip());
    });

    }

}
