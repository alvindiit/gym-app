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
        // Controllers ask for PaymentGateway; this decides which gateway they get.
        $this->app->bind(\App\Payments\PaymentGateway::class, fn () => new \App\Payments\BillplzGateway(config('services.billplz')));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
