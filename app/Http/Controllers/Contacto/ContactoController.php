<?php

namespace App\Http\Controllers\Contacto;

use App\Http\Controllers\Controller;
use App\Http\Requests\Contacto\SolicitudContactoRequest;
use App\Mail\Contacto\NuevaSolicitudContacto;
use App\Models\SolicitudContacto;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * "Contáctanos" sales channel: the public form of the landing page.
 * The inbox for received requests lives in the Dinamite Team panel (Panel\ContactoController).
 */
class ContactoController extends Controller
{
    public const MENSAJE_ENVIADO = '¡Gracias! Recibimos tu solicitud y te contactaremos pronto.';

    public function store(SolicitudContactoRequest $request): RedirectResponse
    {
        $volver = redirect()->to(url('/').'#contacto');

        // Bots that fill the honeypot get the same answer, but nothing is stored.
        if ($request->esSpam()) {
            return $volver->with('success', self::MENSAJE_ENVIADO);
        }

        $solicitud = SolicitudContacto::create([...$request->datosSolicitud(), 'ip' => $request->ip()]);

        $this->notificarVentas($solicitud);

        return $volver->with('success', self::MENSAJE_ENVIADO);
    }

    /**
     * E-mail the sales team. A mail failure never loses the request: it stays in the panel.
     */
    private function notificarVentas(SolicitudContacto $solicitud): void
    {
        $destino = config('services.ventas.correo');

        if (blank($destino)) {
            return;
        }

        try {
            Mail::to($destino)->send(new NuevaSolicitudContacto($solicitud));
        } catch (Throwable $e) {
            Log::warning('No se pudo enviar el correo de la solicitud de contacto.', ['id' => $solicitud->getKey(), 'error' => $e->getMessage()]);
        }
    }
}
