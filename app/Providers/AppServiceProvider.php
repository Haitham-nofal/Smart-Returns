<?php

namespace App\Providers;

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
    }
}
