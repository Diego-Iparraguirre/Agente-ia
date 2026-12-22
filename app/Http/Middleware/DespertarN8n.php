<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Wakes up an n8n server that sleeps when idle (`services.n8n.despertar`), so it
 * is ready when the user reaches the AI features. It runs after the response and
 * only calls the health endpoint: no workflow is executed.
 */
class DespertarN8n
{
    private const SEGUNDOS_ENTRE_AVISOS = 120;

    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        $url = config('services.n8n.postulaciones_cv_webhook_url');

        if (config('services.n8n.despertar') !== true || ! $url) {
            return;
        }

        if (! $request->routeIs('login') && $request->user() === null) {
            return;
        }

        try {
            if (Cache::add('n8n.despertar', true, self::SEGUNDOS_ENTRE_AVISOS)) {
                $partes = parse_url($url);
                $puerto = isset($partes['port']) ? ':'.$partes['port'] : '';

                Http::timeout(5)->get($partes['scheme'].'://'.$partes['host'].$puerto.'/healthz');
            }
        } catch (Throwable) {
            // A sleeping server may reject the first call: it wakes up anyway.
        }
    }
}
