<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\VisitaPagina;
use Illuminate\View\View;

class VisitasController extends Controller
{
    public function index(): View
    {
        $totalVisitas = VisitaPagina::query()->count();
        $visitasHoy = VisitaPagina::query()->deHoy()->count();
        $visitasSemana = VisitaPagina::query()->deUltimosDias(7)->count();
        $visitasMes = VisitaPagina::query()->deUltimosDias(30)->count();

        $visitantesUnicosHoy = VisitaPagina::query()->deHoy()->distinct('ip')->count('ip');
        $visitantesUnicosMes = VisitaPagina::query()->deUltimosDias(30)->distinct('ip')->count('ip');

        $porDia = VisitaPagina::query()
            ->deUltimosDias(30)
            ->selectRaw('DATE(created_at) as fecha, COUNT(*) as total, COUNT(DISTINCT ip) as unicos')
            ->groupBy('fecha')
            ->orderBy('fecha')
            ->get()
            ->keyBy('fecha');

        $diasConDatos = collect();
        for ($i = 29; $i >= 0; $i--) {
            $fecha = today()->subDays($i)->toDateString();
            $entrada = $porDia->get($fecha);
            $diasConDatos->push([
                'fecha' => $fecha,
                'total' => $entrada?->total ?? 0,
                'unicos' => $entrada?->unicos ?? 0,
            ]);
        }

        return view('panel.visitas.index', compact(
            'totalVisitas',
            'visitasHoy',
            'visitasSemana',
            'visitasMes',
            'visitantesUnicosHoy',
            'visitantesUnicosMes',
            'diasConDatos',
        ));
    }
}
