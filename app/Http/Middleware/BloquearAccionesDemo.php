<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Blocks destructive actions (delete, disable, release) for the demo account,
 * so visitors cannot remove the data used in the presentation.
 */
class BloquearAccionesDemo
{
    public const MENSAJE = 'Esta acción no está disponible en la demo.';

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->puedeEliminarDatos() !== false) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => self::MENSAJE], 403);
        }

        return back()->with('warning', self::MENSAJE);
    }
}
