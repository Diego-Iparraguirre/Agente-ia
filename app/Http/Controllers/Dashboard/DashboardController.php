<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Services\Dashboard\MetricasDashboard;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Dashboard: key indicators, warnings, upcoming deadlines, setup checklist,
 * recruitment analytics for the selected period and recent activity (admins).
 */
class DashboardController extends Controller
{
    public function __construct(private readonly MetricasDashboard $metricas) {}

    public function index(Request $request): View
    {
        $usuario = $request->user();
        $periodo = $this->metricas->periodoValido($request->query('periodo'));
        $pasos = $this->metricas->primerosPasos($usuario);

        return view('dashboard.index', [
            'periodo' => $periodo,
            'periodos' => MetricasDashboard::PERIODOS,
            'indicadores' => $this->metricas->indicadores($periodo),
            'avisos' => $this->metricas->avisos($usuario),
            'proximos' => $this->metricas->proximosAVencer(),
            'pasos' => $pasos,
            'pasosPendientes' => collect($pasos)->where('hecho', false)->count(),
            'embudo' => $this->metricas->embudo($periodo),
            'origenes' => $this->metricas->porOrigen($periodo),
            'tiempo' => $this->metricas->tiempoContratacion($periodo),
            'actividad' => $usuario->puedeAdministrarSistema() ? $this->metricas->actividadReciente() : null,
        ]);
    }
}
