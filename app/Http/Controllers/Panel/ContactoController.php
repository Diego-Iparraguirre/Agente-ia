<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\SolicitudContacto;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ContactoController extends Controller
{
    public function index(Request $request): View
    {
        $filtro = $request->query('estado') === 'atendidas' ? 'atendidas' : 'pendientes';

        return view('panel.contacto.index', [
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

    public function marcarAtendido(SolicitudContacto $solicitud): RedirectResponse
    {
        if ($solicitud->atendido) {
            return back()->with('warning', 'La solicitud ya estaba marcada como atendida.');
        }

        $solicitud->marcarAtendido();

        auditar('contacto.atendido', 'Marcó como atendida la solicitud de contacto de '.$solicitud->empresa, $solicitud);

        return back()->with('success', 'Solicitud de '.$solicitud->empresa.' marcada como atendida.');
    }
}
