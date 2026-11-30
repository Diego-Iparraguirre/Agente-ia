<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EsEquipoDinamite
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()) {
            return redirect()->route('panel.login');
        }

        abort_unless($request->user()->esEquipoDinamite(), 403, 'Acceso restringido al equipo Dinamite.');

        return $next($request);
    }
}
