<?php

use App\Http\Middleware\AsegurarAgentesDisponibles;
use App\Http\Middleware\BloquearAccionesDemo;
use App\Http\Middleware\CerrarSesionDeshabilitada;
use App\Http\Middleware\DespertarN8n;
use App\Http\Middleware\EsEquipoDinamite;
use App\Http\Middleware\ExpirarSesionDemo;
use App\Http\Middleware\SoloSitioVenta;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            CerrarSesionDeshabilitada::class,
            ExpirarSesionDemo::class,
            DespertarN8n::class,
        ]);

        $middleware->alias([
            'agentes' => AsegurarAgentesDisponibles::class,
            'sin-demo' => BloquearAccionesDemo::class,
            'sitio-venta' => SoloSitioVenta::class,
            'es-equipo-dinamite' => EsEquipoDinamite::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
