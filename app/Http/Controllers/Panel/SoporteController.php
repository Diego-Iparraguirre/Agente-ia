<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\SolicitudSoporte;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SoporteController extends Controller
{
    public function index(Request $request): View
    {
        $filtro = $request->query('estado') === 'atendidas' ? 'atendidas' : 'pendientes';

        return view('panel.soporte.index', [
            'solicitudes' => SolicitudSoporte::query()
                ->with('user')
                ->where('estado', $filtro === 'atendidas' ? SolicitudSoporte::ATENDIDO : SolicitudSoporte::PENDIENTE)
                ->latest('id')
                ->paginate(15)
                ->withQueryString(),
            'filtro' => $filtro,
            'pendientes' => SolicitudSoporte::query()->pendientes()->count(),
        ]);
    }

    public function marcarAtendido(SolicitudSoporte $solicitud): RedirectResponse
    {
        if ($solicitud->estaAtendido()) {
            return back()->with('warning', 'El ticket ya estaba marcado como atendido.');
        }

        $solicitud->marcarAtendido();

        return back()->with('success', 'Ticket de '.$solicitud->user->name.' marcado como atendido.');
    }
}
