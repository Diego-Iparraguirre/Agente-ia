<?php

namespace App\Http\Controllers\Contratacion;

use App\Http\Controllers\Controller;
use App\Http\Requests\Contratacion\ActualizarFinContratoRequest;
use App\Http\Requests\Contratacion\LiberarContratacionRequest;
use App\Models\Postulacion;
use App\Services\Contratacion\LiberacionContratos;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

/**
 * Hires of every requirement: active ones (with their contract end) and released ones.
 */
class ContratacionController extends Controller
{
    /**
     * Contract-end filters for the active tab: key => label.
     */
    public const FILTROS_FIN = [
        'proximo' => 'Terminan en 15 días',
        'vencido' => 'Fin de contrato vencido',
        'sin_fecha' => 'Sin fecha de fin',
    ];

    public function index(Request $request): View
    {
        abort_unless($request->user()?->puedeGestionarPostulaciones(), 403);

        $vista = $request->query('vista') === 'liberados' ? 'liberados' : 'activos';
        $busqueda = mb_substr(trim((string) $request->query('q', '')), 0, 100);
        $fin = $vista === 'activos' && array_key_exists((string) $request->query('fin'), self::FILTROS_FIN)
            ? (string) $request->query('fin')
            : null;
        $hoy = today()->toDateString();

        $contrataciones = Postulacion::query()
            ->with(['persona.empleado', 'candidato', 'requerimiento', 'origen'])
            ->where('estado', $vista === 'liberados' ? Postulacion::ESTADO_LIBERADO : Postulacion::ESTADO_CONTRATADO)
            ->when($busqueda !== '', function (Builder $query) use ($busqueda): void {
                // Every word must appear in the applicant's names/surnames or in the requirement title.
                foreach (preg_split('/\s+/u', $busqueda) ?: [] as $palabra) {
                    $patron = '%'.addcslashes($palabra, '%_\\').'%';
                    $nombre = fn (Builder $q) => $q->where('nombres', 'like', $patron)->orWhere('apellidos', 'like', $patron);

                    $query->where(fn (Builder $q) => $q
                        ->whereHas('persona', $nombre)
                        ->orWhereHas('candidato', $nombre)
                        ->orWhereHas('requerimiento', fn (Builder $r) => $r->where('titulo', 'like', $patron)));
                }
            })
            ->when($fin === 'proximo', fn (Builder $q) => $q->whereBetween('fin_contrato', [$hoy, today()->addDays(15)->toDateString()]))
            ->when($fin === 'vencido', fn (Builder $q) => $q->where('fin_contrato', '<', $hoy))
            ->when($fin === 'sin_fecha', fn (Builder $q) => $q->whereNull('fin_contrato'))
            ->when(
                $vista === 'liberados',
                fn (Builder $q) => $q->orderByDesc('liberado_at')->orderByDesc('id'),
                // Active: closest contract end first, open-ended contracts last.
                fn (Builder $q) => $q->orderByRaw('fin_contrato is null')->orderBy('fin_contrato')->orderByDesc('contratado_at'),
            )
            ->paginate(15)
            ->withQueryString();

        return view('contrataciones.index', [
            'contrataciones' => $contrataciones,
            'vista' => $vista,
            'busqueda' => $busqueda,
            'fin' => $fin,
            'filtrosFin' => self::FILTROS_FIN,
            'totalActivos' => Postulacion::query()->where('estado', Postulacion::ESTADO_CONTRATADO)->count(),
            'totalLiberados' => Postulacion::query()->where('estado', Postulacion::ESTADO_LIBERADO)->count(),
        ]);
    }

    public function liberar(LiberarContratacionRequest $request, Postulacion $postulacion, LiberacionContratos $liberacion): RedirectResponse
    {
        try {
            $resultado = $liberacion->liberar($postulacion, $request->validated());
        } catch (RuntimeException $excepcion) {
            return back()->with('error', $excepcion->getMessage());
        }

        $postulacion->refresh()->load(['persona', 'candidato', 'requerimiento']);
        $nombre = $postulacion->postulante()?->nombre_completo ?? 'Candidato';

        auditar(
            'postulacion.liberacion',
            'Liberó a '.$nombre.' del requerimiento «'.($postulacion->requerimiento?->titulo ?? '—').'» ('.$postulacion->motivoLiberacionEtiqueta().')'
                .($resultado['vacante_reabierta'] ? '; reabrió la vacante' : '')
                .($resultado['requerimiento_finalizado'] ? '; el requerimiento quedó finalizado' : '')
                .($resultado['empleado_deshabilitado'] ? '; deshabilitó al empleado' : '').'.',
            $postulacion,
        );

        $mensaje = $nombre.' fue liberado.';
        $mensaje .= $resultado['vacante_reabierta'] ? ' El requerimiento volvió a estar abierto para cubrir la vacante.' : '';
        $mensaje .= $resultado['requerimiento_finalizado'] ? ' Era el último contratado activo: el requerimiento quedó finalizado.' : '';
        $mensaje .= $resultado['empleado_deshabilitado'] ? ' El empleado quedó deshabilitado.' : '';

        return back()->with('success', $mensaje);
    }

    public function actualizarFin(ActualizarFinContratoRequest $request, Postulacion $postulacion): RedirectResponse
    {
        if (! $postulacion->estaContratada()) {
            return back()->with('error', 'Solo se puede cambiar la fecha de fin de una contratación activa.');
        }

        $postulacion->update(['fin_contrato' => $request->validated('fin_contrato')]);

        return back()->with('success', $postulacion->fin_contrato
            ? 'Fecha de fin de contrato actualizada al '.$postulacion->fin_contrato->format('d/m/Y').'.'
            : 'Se quitó la fecha de fin de contrato.');
    }
}
