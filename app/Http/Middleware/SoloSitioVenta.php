<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sales routes (contact form, demo) only exist on the vendor sales site
 * (`app.sitio_venta`); customer installations answer 404.
 */
class SoloSitioVenta
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(config('app.sitio_venta') === true, 404);

        return $next($request);
    }
}
