<?php

namespace App\Providers;

use App\Payments\Services\PaymentProviderRegistry;
use App\Payments\Telegram\TelegramStarsProvider;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(PaymentProviderRegistry::class, function () {
            return new PaymentProviderRegistry([
                new TelegramStarsProvider(),
            ]);
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
