<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\SolicitudContacto;
use App\Models\SolicitudSoporte;
use Illuminate\View\View;

class PanelController extends Controller
{
    public function index(): View
    {
        return view('panel.dashboard', [
            'contactosPendientes' => SolicitudContacto::query()->pendientes()->count(),
            'soportesPendientes' => SolicitudSoporte::query()->pendientes()->count(),
        ]);
    }
}
