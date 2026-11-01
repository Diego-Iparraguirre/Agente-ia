<?php

namespace App\Http\Middleware;

use App\Http\Requests\Auth\LoginRequest;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ends the session of a user whose access was disabled while they were signed in.
 */
class CerrarSesionDeshabilitada
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->estaActivo() === false) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                return response()->json(['message' => LoginRequest::MENSAJE_CUENTA_DESHABILITADA], 401);
            }

            return redirect()->route('login')->withErrors(['email' => LoginRequest::MENSAJE_CUENTA_DESHABILITADA]);
        }

        return $next($request);
    }
}
