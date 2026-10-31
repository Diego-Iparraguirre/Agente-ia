<?php

namespace App\Providers;

use App\Services\Plan\PlanOrganizacion;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // One instance per request / queued job, so the plan is resolved once and never stale.
        $this->app->scoped(PlanOrganizacion::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
