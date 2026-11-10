<?php

namespace App\Http\Middleware;

use App\Services\Demo\CuentaDemo;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Limits each demo visit to `demo.minutos_sesion` minutes. A demo session that
 * started without the landing button (signing in with the demo password) gets
 * its visit started now.
 */
class ExpirarSesionDemo
{
    public const MENSAJE = 'Tu sesión de demo terminó. Contáctanos para implementarlo en tu empresa.';

    public function __construct(private readonly CuentaDemo $cuentaDemo) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->esDemo() !== true) {
            return $next($request);
        }

        if (! $this->cuentaDemo->tieneVisita($request)) {
            $this->cuentaDemo->iniciarVisita($request);
        }

        if (! $this->cuentaDemo->visitaExpirada($request)) {
            return $next($request);
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->expectsJson()) {
            return response()->json(['message' => self::MENSAJE], 401);
        }

        return redirect()->to(url('/').'#contacto')->with('warning', self::MENSAJE);
    }
}
