<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Blocks the AI agent features (n8n assistant, CV extraction, LinkedIn scan)
 * when the organization plan does not include agents.
 */
class AsegurarAgentesDisponibles
{
    public const MENSAJE = 'Esta función usa agentes de IA y requiere el plan Premium.';

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->tieneAgentes() === true) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => self::MENSAJE], 403);
        }

        return back()->with('warning', self::MENSAJE);
    }
}
