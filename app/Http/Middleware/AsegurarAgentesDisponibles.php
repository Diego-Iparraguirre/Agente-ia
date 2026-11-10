<?php

namespace App\Http\Middleware;

use App\Services\Demo\CuentaDemo;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Blocks the AI agent features (n8n assistant, CV extraction, LinkedIn scan)
 * when the organization plan does not include agents. The demo account uses
 * them with a daily quota per visitor and agent (`agentes:asistente`, `agentes:cv`, `agentes:linkedin`).
 */
class AsegurarAgentesDisponibles
{
    public const MENSAJE = 'Esta función usa agentes de IA y requiere el plan Superior.';

    public const MENSAJE_LIMITE_DEMO = 'Alcanzaste el límite diario de la demo para este agente de IA. Contáctanos para contratar el plan Superior.';

    public function __construct(private readonly CuentaDemo $cuentaDemo) {}

    public function handle(Request $request, Closure $next, ?string $agente = null): Response
    {
        $usuario = $request->user();

        if ($usuario?->esDemo() === true && $agente !== null) {
            if ($this->cuentaDemo->usosRestantes($request, $agente) <= 0) {
                return $this->rechazar($request, self::MENSAJE_LIMITE_DEMO);
            }

            $response = $next($request);

            if ($response->getStatusCode() < 400) {
                $this->cuentaDemo->registrarUso($request, $usuario, $agente);
            }

            return $response;
        }

        if ($usuario?->esDemo() !== true && $usuario?->tieneAgentes() === true) {
            return $next($request);
        }

        return $this->rechazar($request, self::MENSAJE);
    }

    private function rechazar(Request $request, string $mensaje): Response
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $mensaje], 403);
        }

        return back()->with('warning', $mensaje);
    }
}
