<?php

namespace App\Providers;

use App\Models\User;
use App\Services\Configuracion\Ajustes;
use App\Services\Plan\PlanOrganizacion;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\Event;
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

        // System settings edited from Configuración (override .env values).
        $this->app->singleton(Ajustes::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        app(Ajustes::class)->aplicar();

        // Access audit: sign in, sign out and failed attempts.
        Event::listen(Login::class, fn (Login $evento) => auditar('acceso.inicio', 'Inició sesión', usuario: $evento->user instanceof User ? $evento->user : null));
        Event::listen(Logout::class, function (Logout $evento): void {
            if ($evento->user instanceof User) {
                auditar('acceso.cierre', 'Cerró sesión', usuario: $evento->user);
            }
        });
        Event::listen(Failed::class, fn (Failed $evento) => auditar(
            'acceso.fallido',
            'Intento de inicio de sesión fallido para '.mb_substr((string) ($evento->credentials['email'] ?? 'correo desconocido'), 0, 100),
            usuario: $evento->user instanceof User ? $evento->user : null,
        ));
    }
}
