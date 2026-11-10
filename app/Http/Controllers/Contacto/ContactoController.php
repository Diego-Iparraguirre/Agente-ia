<?php

namespace App\Http\Controllers\Contacto;

use App\Http\Controllers\Controller;
use App\Http\Requests\Contacto\SolicitudContactoRequest;
use App\Mail\Contacto\NuevaSolicitudContacto;
use App\Models\SolicitudContacto;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use Throwable;

/**
 * "Contáctanos" sales channel: the public form of the landing page and the
 * Configuración › Solicitudes de contacto panel (admin only).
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

    public function index(Request $request): View
    {
        $this->autorizar($request);

        $filtro = $request->query('estado') === 'atendidas' ? 'atendidas' : 'pendientes';

        return view('configuracion.contacto.index', [
            'solicitudes' => SolicitudContacto::query()
                ->with('plan')
                ->where('atendido', $filtro === 'atendidas')
                ->latest('id')
                ->paginate(15)
                ->withQueryString(),
            'filtro' => $filtro,
            'pendientes' => SolicitudContacto::query()->pendientes()->count(),
        ]);
    }

    public function marcarAtendido(Request $request, SolicitudContacto $solicitud): RedirectResponse
    {
        $this->autorizar($request);

        if ($solicitud->atendido) {
            return back()->with('warning', 'La solicitud ya estaba marcada como atendida.');
        }

        $solicitud->marcarAtendido();

        auditar('contacto.atendido', 'Marcó como atendida la solicitud de contacto de '.$solicitud->empresa, $solicitud);

        return back()->with('success', 'Solicitud de '.$solicitud->empresa.' marcada como atendida.');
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

    private function autorizar(Request $request): void
    {
        abort_unless($request->user()->puedeAdministrarSistema(), 403, 'Solo un administrador puede ver las solicitudes de contacto.');
    }
}
