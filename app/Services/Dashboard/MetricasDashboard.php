<?php

namespace App\Services\Dashboard;

use App\Models\Auditoria;
use App\Models\Departamento;
use App\Models\Empleado;
use App\Models\Empresa;
use App\Models\EscaneoLinkedin;
use App\Models\FirmaRequerimiento;
use App\Models\Modalidad;
use App\Models\OrigenCandidato;
use App\Models\Postulacion;
use App\Models\Requerimiento;
use App\Models\Suscripcion;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Figures shown on the dashboard. "Current state" figures ignore the period;
 * activity figures (hires, funnel, sources, time to hire) use it.
 */
class MetricasDashboard
{
    /**
     * Allowed periods: key => label.
     */
    public const PERIODOS = [
        '30' => 'Últimos 30 días',
        '90' => 'Últimos 90 días',
        'anio' => 'Este año',
    ];

    /**
     * States of an application that was hired at some point (released hires included).
     */
    private const FUE_CONTRATADO = [Postulacion::ESTADO_CONTRATADO, Postulacion::ESTADO_LIBERADO];

    public function periodoValido(?string $periodo): string
    {
        return array_key_exists((string) $periodo, self::PERIODOS) ? (string) $periodo : '30';
    }

    /**
     * Start of the period and start of the previous period of the same length.
     *
     * @return array{desde: Carbon, anterior: Carbon}
     */
    public function rango(string $periodo): array
    {
        $ahora = now();
        $desde = match ($periodo) {
            '90' => $ahora->copy()->subDays(90)->startOfDay(),
            'anio' => $ahora->copy()->startOfYear(),
            default => $ahora->copy()->subDays(30)->startOfDay(),
        };

        return ['desde' => $desde, 'anterior' => $desde->copy()->sub($desde->diff($ahora))];
    }

    /**
     * @return array{abiertos: int, pendientes: int, vacantes_por_cubrir: int, vacantes_totales: int, contrataciones: int, contrataciones_anterior: int}
     */
    public function indicadores(string $periodo): array
    {
        ['desde' => $desde, 'anterior' => $anterior] = $this->rango($periodo);

        $abiertos = Requerimiento::query()->where('estado', 'firmado')->withCount('postulacionesContratadas')->get();
        $vacantesTotales = (int) $abiertos->sum('cantidad_vacantes');
        $cubiertas = (int) $abiertos->sum(fn (Requerimiento $r): int => min($r->postulaciones_contratadas_count, $r->cantidad_vacantes));

        // Hires by hire date: later releases still count as hires of their period.
        $contratadas = fn (Carbon $inicio, ?Carbon $fin = null): int => Postulacion::query()
            ->whereNotNull('contratado_at')
            ->where('contratado_at', '>=', $inicio)
            ->when($fin, fn ($q) => $q->where('contratado_at', '<', $fin))
            ->count();

        return [
            'abiertos' => $abiertos->count(),
            'pendientes' => Requerimiento::query()->where('estado', 'pendiente')->count(),
            'vacantes_por_cubrir' => $vacantesTotales - $cubiertas,
            'vacantes_totales' => $vacantesTotales,
            'contrataciones' => $contratadas($desde),
            'contrataciones_anterior' => $contratadas($anterior, $desde),
        ];
    }

    /**
     * Actionable warnings for the current user (each with a link).
     *
     * @return list<array{tipo: string, mensaje: string, enlace: string, accion: string}>
     */
    public function avisos(User $usuario): array
    {
        $avisos = [];
        $hoy = today();

        $vencidos = Requerimiento::query()->where('estado', 'firmado')->whereDate('fecha_limite', '<', $hoy)->count();
        $porVencer = Requerimiento::query()->where('estado', 'firmado')->whereBetween('fecha_limite', [$hoy, $hoy->copy()->addDays(7)])->count();

        if ($vencidos > 0) {
            $avisos[] = ['tipo' => 'error', 'mensaje' => $vencidos.' '.($vencidos === 1 ? 'requerimiento superó' : 'requerimientos superaron').' su fecha límite sin cubrir las vacantes.', 'enlace' => route('postulaciones.index'), 'accion' => 'Revisar'];
        }

        if ($porVencer > 0) {
            $avisos[] = ['tipo' => 'warning', 'mensaje' => $porVencer.' '.($porVencer === 1 ? 'requerimiento vence' : 'requerimientos vencen').' en los próximos 7 días.', 'enlace' => route('postulaciones.index'), 'accion' => 'Ver pipeline'];
        }

        if ($usuario->puedeFirmar() && ($pendientes = Requerimiento::query()->where('estado', 'pendiente')->count()) > 0) {
            $avisos[] = ['tipo' => 'warning', 'mensaje' => $pendientes.' '.($pendientes === 1 ? 'requerimiento espera' : 'requerimientos esperan').' tu firma.', 'enlace' => route('requerimientos.index', ['estado' => 'pendiente']), 'accion' => 'Firmar'];
        }

        if (($incompletos = count(Empleado::idsActivosIncompletos())) > 0) {
            $avisos[] = ['tipo' => 'warning', 'mensaje' => $incompletos.' '.($incompletos === 1 ? 'empleado tiene' : 'empleados tienen').' datos incompletos.', 'enlace' => route('empleados.index', ['incompletos' => 1]), 'accion' => 'Completar'];
        }

        if ($usuario->puedeGestionarPostulaciones()) {
            $porTerminar = Postulacion::query()->where('estado', Postulacion::ESTADO_CONTRATADO)->whereBetween('fin_contrato', [$hoy->toDateString(), $hoy->copy()->addDays(15)->toDateString()])->count();
            $terminados = Postulacion::query()->where('estado', Postulacion::ESTADO_CONTRATADO)->whereDate('fin_contrato', '<', $hoy)->count();

            if ($terminados > 0) {
                $avisos[] = ['tipo' => 'error', 'mensaje' => $terminados.' '.($terminados === 1 ? 'contrato ya pasó su fecha de fin y sigue activo.' : 'contratos ya pasaron su fecha de fin y siguen activos.'), 'enlace' => route('contrataciones.index', ['fin' => 'vencido']), 'accion' => 'Liberar'];
            }

            if ($porTerminar > 0) {
                $avisos[] = ['tipo' => 'warning', 'mensaje' => $porTerminar.' '.($porTerminar === 1 ? 'contrato termina' : 'contratos terminan').' en los próximos 15 días.', 'enlace' => route('contrataciones.index', ['fin' => 'proximo']), 'accion' => 'Revisar'];
            }
        }

        if (($escaneos = EscaneoLinkedin::query()->activos()->count()) > 0) {
            $avisos[] = ['tipo' => 'info', 'mensaje' => $escaneos.' '.($escaneos === 1 ? 'escaneo' : 'escaneos').' de LinkedIn en curso.', 'enlace' => route('postulaciones.index'), 'accion' => 'Ver'];
        }

        if ($usuario->puedeGestionarPlan()) {
            $vigente = Suscripcion::vigente();

            if ($vigente?->estaPorVencer()) {
                $dias = $vigente->diasRestantes();
                $avisos[] = ['tipo' => 'warning', 'mensaje' => 'Tu plan '.$vigente->plan?->nombre_plan.' vence en '.$dias.' '.($dias === 1 ? 'día' : 'días').'.', 'enlace' => route('planes.index'), 'accion' => 'Renovar'];
            } elseif (! $vigente && ($vencida = Suscripcion::ultimaVencida())) {
                $avisos[] = ['tipo' => 'error', 'mensaje' => 'Tu plan '.$vencida->plan?->nombre_plan.' venció: los agentes de IA están deshabilitados.', 'enlace' => route('planes.index'), 'accion' => 'Renovar'];
            }
        }

        return $avisos;
    }

    /**
     * Signed requirements ordered by deadline (overdue first), with vacancy progress.
     */
    public function proximosAVencer(int $limite = 5): Collection
    {
        return Requerimiento::query()
            ->with(['departamento', 'empleado.persona'])
            ->withCount('postulacionesContratadas')
            ->where('estado', 'firmado')
            ->whereNotNull('fecha_limite')
            ->orderBy('fecha_limite')
            ->limit($limite)
            ->get();
    }

    /**
     * Setup checklist; each step is done when its data exists.
     *
     * @return list<array{titulo: string, descripcion: string, hecho: bool, enlace: ?string, accion: string}>
     */
    public function primerosPasos(User $usuario): array
    {
        $administra = $usuario->puedeAdministrarSistema();

        return [
            [
                'titulo' => 'Registra los datos de la empresa',
                'descripcion' => 'Se usan como receptor de las facturas y boletas.',
                'hecho' => Empresa::actual() !== null,
                'enlace' => $administra ? route('configuracion.index') : null,
                'accion' => 'Configurar',
            ],
            [
                'titulo' => 'Revisa los catálogos',
                'descripcion' => 'Departamentos y modalidades para los requerimientos.',
                'hecho' => Departamento::query()->exists() && Modalidad::query()->exists(),
                'enlace' => $administra ? route('configuracion.catalogos.index') : null,
                'accion' => 'Ver catálogos',
            ],
            [
                'titulo' => 'Registra a tus reclutadores',
                'descripcion' => 'Empleados activos con rol Reclutador, responsables de los requerimientos.',
                'hecho' => Empleado::query()->reclutadores()->exists(),
                'enlace' => route('empleados.create'),
                'accion' => 'Registrar',
            ],
            [
                'titulo' => 'Crea y firma tu primer requerimiento',
                'descripcion' => 'Al firmarlo se abre su proceso de postulación.',
                'hecho' => Requerimiento::query()->whereIn('estado', ['firmado', 'completo', Requerimiento::ESTADO_FINALIZADO])->exists(),
                'enlace' => route('requerimientos.create'),
                'accion' => 'Crear',
            ],
        ];
    }

    /**
     * Recruitment funnel for applications received in the period.
     *
     * @return list<array{etapa: string, total: int, porcentaje: int}>
     */
    public function embudo(string $periodo): array
    {
        $postulaciones = Postulacion::query()->where('created_at', '>=', $this->rango($periodo)['desde']);

        $total = (clone $postulaciones)->count();
        $evaluados = (clone $postulaciones)->whereIn('estado', [Postulacion::ESTADO_EVALUADO, ...self::FUE_CONTRATADO])->count();
        $contratados = (clone $postulaciones)->whereIn('estado', self::FUE_CONTRATADO)->count();

        $porcentaje = fn (int $valor): int => $total > 0 ? (int) round($valor / $total * 100) : 0;

        return [
            ['etapa' => 'Postulantes', 'total' => $total, 'porcentaje' => $total > 0 ? 100 : 0],
            ['etapa' => 'Evaluados', 'total' => $evaluados, 'porcentaje' => $porcentaje($evaluados)],
            ['etapa' => 'Contratados', 'total' => $contratados, 'porcentaje' => $porcentaje($contratados)],
        ];
    }

    /**
     * Applicants and hires per candidate source in the period.
     *
     * @return list<array{origen: string, postulantes: int, contratados: int, efectividad: int}>
     */
    public function porOrigen(string $periodo): array
    {
        $desde = $this->rango($periodo)['desde'];

        return collect([OrigenCandidato::INTERNO, OrigenCandidato::CV, OrigenCandidato::LINKEDIN])
            ->map(function (string $origen) use ($desde): array {
                $consulta = Postulacion::query()
                    ->where('created_at', '>=', $desde)
                    ->whereHas('origen', fn ($q) => $q->where('nombre_origen', $origen));

                $postulantes = (clone $consulta)->count();
                $contratados = (clone $consulta)->whereIn('estado', self::FUE_CONTRATADO)->count();

                return [
                    'origen' => $origen === OrigenCandidato::INTERNO ? 'Internos' : $origen,
                    'postulantes' => $postulantes,
                    'contratados' => $contratados,
                    'efectividad' => $postulantes > 0 ? (int) round($contratados / $postulantes * 100) : 0,
                ];
            })
            ->all();
    }

    /**
     * Average days between the signature and the completion of the requirements closed in the period.
     *
     * @return array{promedio: ?int, minimo: ?int, maximo: ?int, cerrados: int}
     */
    public function tiempoContratacion(string $periodo): array
    {
        $dias = Requerimiento::query()
            ->whereIn('estado', ['completo', Requerimiento::ESTADO_FINALIZADO])
            ->whereNotNull('completado_at')
            ->where('completado_at', '>=', $this->rango($periodo)['desde'])
            ->get(['id', 'completado_at'])
            ->map(function (Requerimiento $requerimiento): ?int {
                $firmado = FirmaRequerimiento::query()->where('fk_requerimiento', $requerimiento->id)->min('created_at');

                return $firmado ? max(0, (int) Carbon::parse($firmado)->diffInDays($requerimiento->completado_at)) : null;
            })
            ->filter(fn (?int $valor): bool => $valor !== null)
            ->values();

        return [
            'promedio' => $dias->isNotEmpty() ? (int) round($dias->avg()) : null,
            'minimo' => $dias->min(),
            'maximo' => $dias->max(),
            'cerrados' => $dias->count(),
        ];
    }

    /**
     * Latest audit entries (admins only).
     */
    public function actividadReciente(int $limite = 8): Collection
    {
        return Auditoria::query()->with('user:id,name,email')->latest('id')->limit($limite)->get();
    }
}
