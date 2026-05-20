<?php

namespace App\Providers;

use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Broadcast;
use App\Services\EscrowService;

class AppServiceProvider extends ServiceProvider
{
    public function register()
    {
        // Bind EscrowService as a singleton
        $this->app->singleton(EscrowService::class, function ($app) {
            return new EscrowService();
        });
    }

    public function boot()
    {
        // Broadcast::routes(['middleware' => ['auth:api']]);
        Schema::defaultStringLength(191);
    }
}
