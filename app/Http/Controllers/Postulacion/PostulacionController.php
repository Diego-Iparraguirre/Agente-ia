<?php

namespace App\Http\Controllers\Postulacion;

use App\Http\Controllers\Controller;
use App\Http\Requests\Postulacion\ContratarRequest;
use App\Http\Requests\Postulacion\GenerarActaRequest;
use App\Http\Requests\Postulacion\SubirCvRequest;
use App\Jobs\Postulacion\EscanearLinkedinJob;
use App\Models\ActaContratacion;
use App\Models\CandidatoExterno;
use App\Models\Empleado;
use App\Models\EscaneoLinkedin;
use App\Models\OrigenCandidato;
use App\Models\Persona;
use App\Models\Postulacion;
use App\Models\Requerimiento;
use App\Models\Rol;
use App\Services\Contratacion\LiberacionContratos;
use App\Services\Postulacion\CoincidenciaHabilidades;
use App\Services\Postulacion\NormalizadorCandidatos;
use App\Services\Postulacion\RegistroCandidatosExternos;
use App\Support\Telefono;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class PostulacionController extends Controller
{
    /**
     * Private disk for CVs and closing acts (not reachable through /storage).
     */
    private const DISCO = 'local';

    /**
     * Legacy disk used before files were moved to private storage.
     */
    private const DISCO_LEGADO = 'public';

    public function __construct(
        private readonly NormalizadorCandidatos $normalizador,
        private readonly CoincidenciaHabilidades $coincidencia,
        private readonly RegistroCandidatosExternos $registroCandidatos,
    ) {}

    /**
     * Display the requirements directory for the recruitment pipeline.
     */
    public function index(Request $request): View
    {
        // The directory opens on signed requirements: the ones whose pipeline is open.
        $estado = (string) $request->query('estado', 'firmado');

        if (! in_array($estado, ['todos', 'firmado', 'completo', Requerimiento::ESTADO_FINALIZADO], true)) {
            $estado = 'firmado';
        }

        $busqueda = mb_substr(trim((string) $request->query('q')), 0, 100);

        $requerimientos = Requerimiento::query()
            ->with(['empleado.persona', 'departamento', 'modalidad'])
            ->when($busqueda !== '', function ($query) use ($busqueda): void {
                // Every word must appear in the requirement title.
                foreach (preg_split('/\s+/u', $busqueda) ?: [] as $palabra) {
                    $query->where('titulo', 'like', $this->patronLike($palabra));
                }
            })
            ->withCount('postulaciones')
            ->withCount('postulacionesContratadas')
            ->withExists(['escaneosLinkedin as escaneo_linkedin_activo' => fn ($query) => $query->activos()])
            ->when($estado !== 'todos', fn ($query) => $query->where('estado', $estado))
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        return view('postulaciones.index', [
            'requerimientos' => $requerimientos,
            'estado' => $estado,
            'busqueda' => $busqueda,
        ]);
    }

    /**
     * `like` pattern that treats % and _ typed by the user as literal characters.
     */
    private function patronLike(string $texto): string
    {
        return '%'.addcslashes($texto, '%_\\').'%';
    }

    /**
     * Show the recruitment pipeline for a requirement.
     */
    public function show(Requerimiento $requerimiento): View
    {
        $requerimiento->load([
            'empleado.persona',
            'empleado.rol',
            'departamento',
            'modalidad',
            'postulaciones.persona',
            'postulaciones.candidato',
            'postulaciones.origen',
        ]);

        $internos = $this->candidatosInternos($requerimiento);
        $postulaciones = $requerimiento->postulaciones;

        $cvs = $this->candidatosPostulados($this->postulacionesPorOrigen($postulaciones, OrigenCandidato::CV), $requerimiento);
        $linkedin = $this->candidatosPostulados($this->postulacionesPorOrigen($postulaciones, OrigenCandidato::LINKEDIN), $requerimiento, porCoincidencia: false);

        $panel = $this->datosPanel($requerimiento);

        return view('postulaciones.show', [
            'requerimiento' => $requerimiento,
            'acta' => $this->actaExistente($requerimiento),
            'internos' => $internos,
            'cvs' => $cvs,
            'linkedin' => $linkedin,
            'escaneoLinkedin' => $this->ultimoEscaneoLinkedin($requerimiento),
            'agentesDisponibles' => request()->user()?->tieneAgentes() === true,
            'tecnicas' => $requerimiento->habilidadesTecnicas(),
            'blandas' => $requerimiento->habilidadesBlandas(),
            ...$panel,
        ]);
    }

    /**
     * Register an active internal employee as an evaluated candidate.
     */
    public function avanzarInterno(Requerimiento $requerimiento, Empleado $empleado): RedirectResponse
    {
        if ($aviso = $requerimiento->avisoPipelineCerrado()) {
            return back()->with('warning', $aviso);
        }

        $empleado->load('persona');

        abort_if(! $empleado->activo || ! $empleado->persona, 404, 'El colaborador interno no está disponible.');

        $postulacion = Postulacion::query()->firstOrNew([
            'fk_persona' => $empleado->persona->getKey(),
            'fk_requerimiento' => $requerimiento->getKey(),
        ]);

        if ($postulacion->exists && $postulacion->estaContratada()) {
            return back()->with('warning', 'El candidato ya fue contratado para este requerimiento.');
        }

        if ($postulacion->exists && $postulacion->estaLiberada()) {
            return back()->with('warning', 'El candidato fue liberado de este requerimiento; su contratación queda como historial.');
        }

        $postulacion->fill([
            'fk_origen' => OrigenCandidato::idPorNombre(OrigenCandidato::INTERNO),
            'fec_postulacion' => $postulacion->fec_postulacion ?? now()->toDateString(),
            'estado' => Postulacion::ESTADO_EVALUADO,
        ]);

        $postulacion->save();

        return back()->with('success', 'Candidato interno agregado al panel de evaluados.');
    }

    /**
     * Store a CV and create the candidate records atomically.
     */
    public function subirCv(SubirCvRequest $request, Requerimiento $requerimiento): RedirectResponse
    {
        if ($aviso = $requerimiento->avisoPipelineCerrado()) {
            return back()->with('warning', $aviso);
        }

        $archivo = $request->file('cv');
        $ruta = $archivo->store('curriculums', self::DISCO);

        if (! $ruta) {
            return back()->with('error', 'No se pudo almacenar el currículum.');
        }

        try {
            $candidato = $this->normalizador->normalizarCandidato(
                $this->procesarCvConN8n($requerimiento, $ruta)
            );

            // External candidates are stored outside `persona` until they are hired.
            $yaPostulaba = DB::transaction(function () use ($candidato, $requerimiento, $ruta): bool {
                $externo = $this->registroCandidatos->registrar($candidato, $ruta);

                $postulacion = Postulacion::query()->firstOrNew([
                    'fk_candidato' => $externo->getKey(),
                    'fk_requerimiento' => $requerimiento->getKey(),
                ]);

                $yaPostulaba = $postulacion->exists;

                $postulacion->fill([
                    'fk_origen' => $postulacion->fk_origen ?? OrigenCandidato::idPorNombre(OrigenCandidato::CV),
                    'doc_solicitud' => $ruta,
                    'fec_postulacion' => $postulacion->fec_postulacion ?? now()->toDateString(),
                    'estado' => $postulacion->estado ?? Postulacion::ESTADO_INICIAL,
                ])->save();

                return $yaPostulaba;
            });
        } catch (Throwable $excepcion) {
            Storage::disk(self::DISCO)->delete($ruta);

            report($excepcion);

            return back()->with('error', 'No se pudo registrar el currículum. Intenta nuevamente.');
        }

        return back()->with('success', $yaPostulaba
            ? 'El candidato ya postulaba a este requerimiento: se actualizó su currículum.'
            : 'Currículum cargado y candidato registrado correctamente.');
    }

    /**
     * Download a stored CV through an authenticated route.
     */
    public function descargarCv(Postulacion $postulacion): StreamedResponse
    {
        $ruta = $postulacion->doc_solicitud;
        $disco = $ruta ? $this->discoDelArchivo($ruta) : null;

        abort_if($disco === null, 404, 'El currículum no está disponible.');

        $extension = pathinfo($ruta, PATHINFO_EXTENSION);

        return Storage::disk($disco)->download(
            $ruta,
            'cv_'.$postulacion->getKey().($extension !== '' ? '.'.$extension : '')
        );
    }

    /**
     * Queue a background LinkedIn scan (n8n AI agent + Tavily) for the requirement.
     * Only one scan can run at a time per requirement.
     */
    public function escanearLinkedin(Request $request, Requerimiento $requerimiento): RedirectResponse
    {
        $volver = redirect()->route('postulaciones.show', ['requerimiento' => $requerimiento, 'tab' => 'linkedin']);

        if ($aviso = $requerimiento->avisoPipelineCerrado()) {
            return $volver->with('warning', $aviso);
        }

        if (! config('services.n8n.postulaciones_linkedin_webhook_url')) {
            return $volver->with('warning', 'Configura el webhook de n8n para escanear candidatos de LinkedIn.');
        }

        $escaneo = DB::transaction(function () use ($request, $requerimiento): ?EscaneoLinkedin {
            // Serialize requests so double clicks cannot start two scans.
            Requerimiento::query()->lockForUpdate()->findOrFail($requerimiento->getKey());

            if (EscaneoLinkedin::query()->activos()->where('fk_requerimiento', $requerimiento->getKey())->exists()) {
                return null;
            }

            // Scans left unfinished (for example, without a queue worker) are closed as expired.
            EscaneoLinkedin::query()
                ->where('fk_requerimiento', $requerimiento->getKey())
                ->whereIn('estado', [EscaneoLinkedin::EN_COLA, EscaneoLinkedin::EN_PROCESO])
                ->get()
                ->each(fn (EscaneoLinkedin $expirado) => $expirado->finalizar(
                    EscaneoLinkedin::FALLIDO,
                    'El escaneo expiró sin completarse.'
                ));

            return EscaneoLinkedin::create([
                'fk_requerimiento' => $requerimiento->getKey(),
                'fk_user' => $request->user()?->getKey(),
                'estado' => EscaneoLinkedin::EN_COLA,
            ]);
        });

        if ($escaneo === null) {
            return $volver->with('warning', 'Ya hay un escaneo de LinkedIn en curso para este requerimiento. Te avisaremos cuando termine.');
        }

        EscanearLinkedinJob::dispatch($escaneo);

        return $volver->with('success', 'Escaneo de LinkedIn iniciado en segundo plano. Puedes seguir trabajando; te avisaremos cuando termine.');
    }

    /**
     * Stop the running LinkedIn scan of the requirement.
     * A queued scan never starts; a running one discards the n8n results.
     */
    public function cancelarEscaneoLinkedin(Request $request, Requerimiento $requerimiento): JsonResponse|RedirectResponse
    {
        $escaneo = DB::transaction(function () use ($requerimiento): ?EscaneoLinkedin {
            $escaneo = EscaneoLinkedin::query()
                ->where('fk_requerimiento', $requerimiento->getKey())
                ->whereIn('estado', [EscaneoLinkedin::EN_COLA, EscaneoLinkedin::EN_PROCESO])
                ->lockForUpdate()
                ->latest('id')
                ->first();

            $escaneo?->finalizar(EscaneoLinkedin::CANCELADO, 'Escaneo de LinkedIn detenido.');

            return $escaneo;
        });

        $mensaje = $escaneo
            ? 'Escaneo de LinkedIn detenido. No se registrarán los perfiles de este escaneo.'
            : 'No hay un escaneo de LinkedIn en curso para este requerimiento.';

        if ($request->expectsJson()) {
            return response()->json([
                'mensaje' => $mensaje,
                'escaneo' => $this->ultimoEscaneoLinkedin($requerimiento)?->aEstado(),
            ], $escaneo ? 200 : 409);
        }

        return redirect()
            ->route('postulaciones.show', ['requerimiento' => $requerimiento, 'tab' => 'linkedin'])
            ->with('warning', $mensaje);
    }

    /**
     * Status of the latest LinkedIn scan, polled by the pipeline view.
     * When the scan has finished it also returns the refreshed LinkedIn table.
     */
    public function estadoEscaneoLinkedin(Requerimiento $requerimiento): JsonResponse
    {
        $escaneo = $this->ultimoEscaneoLinkedin($requerimiento);

        $datos = ['escaneo' => $escaneo?->aEstado()];

        if ($escaneo && ! $escaneo->estaActivo()) {
            $requerimiento->load(['postulaciones.persona', 'postulaciones.candidato', 'postulaciones.origen']);
            $linkedin = $this->candidatosPostulados(
                $this->postulacionesPorOrigen($requerimiento->postulaciones, OrigenCandidato::LINKEDIN),
                $requerimiento,
                porCoincidencia: false
            );
            $avisoPipeline = $requerimiento->avisoPipelineCerrado();

            $datos['total'] = $linkedin->count();
            $datos['tabla'] = view('postulaciones.partials.linkedin', [
                'requerimiento' => $requerimiento,
                'tecnicas' => $requerimiento->habilidadesTecnicas(),
                'linkedin' => $linkedin,
                'pipelineAbierto' => $avisoPipeline === null,
                'avisoPipeline' => $avisoPipeline,
            ])->render();
        }

        return response()->json($datos);
    }

    /**
     * Toggle a candidate between the initial and evaluated stages.
     */
    public function cambiarEstado(Request $request, Postulacion $postulacion): JsonResponse|RedirectResponse
    {
        if ($postulacion->estaContratada() || $postulacion->estaLiberada()) {
            $mensaje = $postulacion->estaLiberada()
                ? 'Un candidato liberado queda como historial y no cambia de etapa.'
                : 'Un candidato contratado no puede degradarse.';

            return $request->expectsJson()
                ? response()->json(['message' => $mensaje], 422)
                : back()->with('error', $mensaje);
        }

        if ($aviso = $postulacion->requerimiento->avisoPipelineCerrado()) {
            return $request->expectsJson()
                ? response()->json(['message' => $aviso], 422)
                : back()->with('warning', $aviso);
        }

        $nuevoEstado = $postulacion->estaEvaluada()
            ? Postulacion::ESTADO_INICIAL
            : Postulacion::ESTADO_EVALUADO;

        $postulacion->update(['estado' => $nuevoEstado]);

        if ($request->expectsJson()) {
            return response()->json([
                'estado' => $nuevoEstado,
                'etiqueta' => $nuevoEstado === Postulacion::ESTADO_EVALUADO ? 'Evaluado' : 'Inicial',
                'siguiente_accion' => $nuevoEstado === Postulacion::ESTADO_EVALUADO ? 'Degradar' : 'Avanzar',
            ]);
        }

        $mensaje = $nuevoEstado === Postulacion::ESTADO_EVALUADO
            ? 'Candidato avanzado al panel de evaluados.'
            : 'Candidato devuelto a la etapa inicial.';

        return back()->with('success', $mensaje);
    }

    /**
     * Hire an evaluated candidate respecting the requirement vacancy limit.
     */
    public function contratar(ContratarRequest $request, Postulacion $postulacion): RedirectResponse
    {
        $rolNuevoEmpleado = $request->validated('fk_rol');
        $finContrato = $request->validated('fin_contrato');
        $empleadoCreado = false;

        // The transaction returns a warning message when the hire cannot proceed.
        $aviso = DB::transaction(function () use ($postulacion, $rolNuevoEmpleado, $finContrato, &$empleadoCreado): ?string {
            $requerimiento = Requerimiento::query()
                ->lockForUpdate()
                ->findOrFail($postulacion->fk_requerimiento);

            if ($aviso = $requerimiento->avisoPipelineCerrado()) {
                return $aviso;
            }

            // Re-read the application under the lock to avoid acting on stale state.
            $postulacion = Postulacion::query()
                ->lockForUpdate()
                ->findOrFail($postulacion->getKey());

            if ($postulacion->estaContratada()) {
                return 'El candidato ya fue contratado.';
            }

            if ($postulacion->estaLiberada()) {
                return 'El candidato fue liberado de este requerimiento.';
            }

            if (! $postulacion->estaEvaluada()) {
                return 'Solo los candidatos evaluados pueden ser contratados.';
            }

            $contratados = Postulacion::query()
                ->where('fk_requerimiento', $requerimiento->getKey())
                ->where('estado', Postulacion::ESTADO_CONTRATADO)
                ->count();

            if ($contratados >= $requerimiento->cantidad_vacantes) {
                return 'Límite de vacantes alcanzado.';
            }

            // An external candidate becomes an internal employee when hired.
            if ($postulacion->esExterna() && $postulacion->fk_persona === null) {
                $this->convertirEnEmpleado($postulacion, (int) $rolNuevoEmpleado);
                $empleadoCreado = true;
            }

            $postulacion->update([
                'estado' => Postulacion::ESTADO_CONTRATADO,
                'contratado_at' => now(),
                'fin_contrato' => $finContrato,
            ]);

            if (($contratados + 1) >= $requerimiento->cantidad_vacantes) {
                $requerimiento->update(['estado' => 'completo', 'completado_at' => now()]);
            }

            return null;
        });

        if ($aviso !== null) {
            return back()->with('warning', $aviso);
        }

        $postulacion->refresh()->load(['persona', 'candidato', 'requerimiento']);
        auditar(
            'postulacion.contratacion',
            'Contrató a '.($postulacion->postulante()?->nombre_completo ?? 'un candidato').' para «'.$postulacion->requerimiento?->titulo.'»'
                .($empleadoCreado ? ' y lo registró como empleado' : ''),
            $postulacion
        );

        return back()->with('success', $empleadoCreado
            ? 'Candidato contratado y registrado como empleado activo. El requerimiento se actualizó según las vacantes cubiertas.'
            : 'Candidato contratado. El requerimiento se actualizó según las vacantes cubiertas.');
    }

    /**
     * Create the person and employee records of a hired external candidate and link them.
     */
    private function convertirEnEmpleado(Postulacion $postulacion, int $fkRol): void
    {
        $candidato = CandidatoExterno::query()->lockForUpdate()->findOrFail($postulacion->fk_candidato);

        // A candidate already hired for another requirement keeps the same employee record.
        $persona = $candidato->personaContratada ?? Persona::create([
            'nombres' => $candidato->nombres,
            'apellidos' => $candidato->apellidos,
            'celular' => Telefono::normalizar($candidato->celular),
            'correo' => $candidato->correo,
            'habilidades' => $candidato->habilidades,
        ]);

        if (! $persona->empleado()->exists()) {
            Empleado::create([
                'fk_persona' => $persona->getKey(),
                'fk_rol' => $fkRol,
                'fec_incorporacion' => now()->toDateString(),
                'activo' => true,
            ]);
        }

        $candidato->forceFill([
            'fk_persona_contratada' => $persona->getKey(),
            'contratado_at' => $candidato->contratado_at ?? now(),
        ])->save();

        $postulacion->fk_persona = $persona->getKey();
    }

    /**
     * Finalize a requirement whose staff is no longer needed (admin only).
     */
    public function finalizar(Request $request, Requerimiento $requerimiento, LiberacionContratos $liberacion): RedirectResponse
    {
        abort_unless($request->user()?->puedeFirmar(), 403);

        try {
            $liberados = $liberacion->finalizarRequerimiento($requerimiento, $request->boolean('liberar_contratados'));
        } catch (RuntimeException $excepcion) {
            return back()->with('warning', $excepcion->getMessage());
        }

        auditar(
            'requerimiento.finalizacion',
            'Finalizó el requerimiento «'.$requerimiento->titulo.'»'.($liberados > 0 ? ' y liberó a '.$liberados.' '.($liberados === 1 ? 'contratado' : 'contratados') : '').'.',
            $requerimiento,
        );

        return back()->with('success', 'Requerimiento finalizado: el proceso de postulación quedó cerrado.'
            .($liberados > 0 ? ' Se '.($liberados === 1 ? 'liberó 1 contratado' : 'liberaron '.$liberados.' contratados').'.' : ''));
    }

    /**
     * Generate the institutional closing act with a SHA-256 signature.
     */
    public function generarActa(GenerarActaRequest $request, Requerimiento $requerimiento): StreamedResponse
    {
        // A finalized requirement keeps giving access to the act it already issued.
        abort_unless(
            $requerimiento->estaCompleto() || ($requerimiento->estaFinalizado() && $this->actaExistente($requerimiento)),
            422,
            'El acta solo puede generarse cuando el requerimiento está completo.'
        );

        $acta = DB::transaction(function () use ($request, $requerimiento): ActaContratacion {
            // Serialize emissions so a requirement can only ever have one closing act.
            Requerimiento::query()->lockForUpdate()->findOrFail($requerimiento->getKey());

            return $this->actaExistente($requerimiento)
                ?? $this->emitirActa($request, $requerimiento);
        });

        $disco = $acta->ruta_documento ? $this->discoDelArchivo($acta->ruta_documento) : null;

        if ($disco === null) {
            // The act exists but its PDF is missing: rebuild the file for the same act and hash.
            $acta->loadMissing('user');
            $this->generarPdfActa($requerimiento, $acta, $this->contratadosDelActa($acta, $requerimiento));
            $disco = self::DISCO;
        }

        return Storage::disk($disco)->download(
            $acta->ruta_documento,
            'acta_requerimiento_'.$requerimiento->getKey().'.pdf',
            ['Content-Type' => 'application/pdf']
        );
    }

    /**
     * Create the closing act record and its signed PDF.
     */
    private function emitirActa(GenerarActaRequest $request, Requerimiento $requerimiento): ActaContratacion
    {
        $requerimiento->load(['empleado.persona', 'empleado.rol', 'departamento', 'modalidad']);

        $contratados = $this->contratadosDe($requerimiento);

        abort_if($contratados->isEmpty(), 422, 'No hay candidatos contratados para emitir el acta.');

        $fecha = now();

        $cadena = implode('|', [
            $requerimiento->getKey(),
            $requerimiento->titulo,
            $requerimiento->cantidad_vacantes,
            $contratados->map(fn (Postulacion $postulacion): string => $postulacion->getKey().':'.$postulacion->postulante()?->nombre_completo)->implode(','),
            $request->user()->getKey(),
            $request->ip(),
            $fecha->toIso8601String(),
            (string) Str::uuid(),
        ]);

        $acta = new ActaContratacion([
            'fk_requerimiento' => $requerimiento->getKey(),
            'fk_user' => $request->user()->getKey(),
            'hash' => hash('sha256', $cadena),
            'ip_origen' => $request->ip(),
            // Copy of who was hired at issue time: releasing later never changes the act.
            'contratados' => $contratados->map(fn (Postulacion $postulacion): array => [
                'postulacion_id' => $postulacion->getKey(),
                'nombre' => $postulacion->postulante()?->nombre_completo ?? 'Candidato sin nombre',
                'correo' => $postulacion->postulante()?->correo,
                'celular' => $postulacion->postulante()?->celular,
                'origen' => $postulacion->origen?->nombre_origen,
            ])->values()->all(),
        ]);

        $acta->created_at = $fecha;
        $acta->save();
        $acta->setRelation('user', $request->user());

        try {
            $this->generarPdfActa($requerimiento, $acta, $contratados);
        } catch (Throwable $excepcion) {
            $acta->delete();

            throw $excepcion;
        }

        auditar('postulacion.acta_emitida', 'Emitió el acta de contratación de «'.$requerimiento->titulo.'»', $acta);

        return $acta;
    }

    /**
     * Hired applications of a requirement, ordered for the closing act.
     *
     * @return Collection<int, Postulacion>
     */
    private function contratadosDe(Requerimiento $requerimiento): Collection
    {
        return $requerimiento->postulaciones()
            ->with(['persona', 'candidato', 'origen'])
            ->where('estado', Postulacion::ESTADO_CONTRATADO)
            ->orderBy('id')
            ->get();
    }

    /**
     * Applications listed in an issued act (from its stored copy, so later releases do not change it).
     *
     * @return Collection<int, Postulacion>
     */
    private function contratadosDelActa(ActaContratacion $acta, Requerimiento $requerimiento): Collection
    {
        $ids = collect($acta->contratados ?? [])->pluck('postulacion_id')->filter()->all();

        if ($ids === []) {
            return $this->contratadosDe($requerimiento);
        }

        return Postulacion::query()->with(['persona', 'candidato', 'origen'])->whereKey($ids)->orderBy('id')->get();
    }

    /**
     * The closing act already issued for a requirement, if any.
     */
    private function actaExistente(Requerimiento $requerimiento): ?ActaContratacion
    {
        return ActaContratacion::query()
            ->where('fk_requerimiento', $requerimiento->getKey())
            ->orderBy('id')
            ->first();
    }

    /**
     * Most recent LinkedIn scan of the requirement, if any.
     */
    private function ultimoEscaneoLinkedin(Requerimiento $requerimiento): ?EscaneoLinkedin
    {
        return EscaneoLinkedin::query()
            ->where('fk_requerimiento', $requerimiento->getKey())
            ->latest('id')
            ->first();
    }

    /**
     * Resolve the disk that holds a stored file, supporting legacy public files.
     */
    private function discoDelArchivo(string $ruta): ?string
    {
        foreach ([self::DISCO, self::DISCO_LEGADO] as $disco) {
            if (Storage::disk($disco)->exists($ruta)) {
                return $disco;
            }
        }

        return null;
    }

    /**
     * Profile of an external candidate (not an employee), opened from the pipeline.
     * Hired candidates are redirected to their employee profile.
     */
    public function verCandidato(Request $request, CandidatoExterno $candidato): View|RedirectResponse
    {
        $contexto = $request->only(['from', 'requerimiento']);

        if ($candidato->personaContratada) {
            return redirect()->route('empleados.persona.show', ['persona' => $candidato->personaContratada, ...$contexto]);
        }

        $requerimiento = $request->query('from') === 'postulaciones' && ctype_digit((string) $request->query('requerimiento'))
            ? Requerimiento::query()->find((int) $request->query('requerimiento'))
            : null;

        return view('empleados.show', [
            'empleado' => null,
            'persona' => $candidato,
            'requerimientoContexto' => $requerimiento,
            'habilidadesRequeridas' => $requerimiento?->habilidadesTecnicas(),
        ]);
    }

    /**
     * Public verification page for a closing act.
     */
    public function verificarActa(string $hash): View
    {
        $acta = ActaContratacion::query()
            ->with([
                'requerimiento.empleado.persona',
                'requerimiento.departamento',
                'requerimiento.modalidad',
                'requerimiento.postulaciones.persona',
                'requerimiento.postulaciones.candidato',
                'requerimiento.postulaciones.origen',
                'user',
            ])
            ->where('hash', $hash)
            ->first();

        return view('postulaciones.verificar-acta', [
            'acta' => $acta,
            'hashConsultado' => $hash,
        ]);
    }

    /**
     * Build the internal candidate list with the skills match percentage.
     *
     * @return array<int, array<string, mixed>>
     */
    private function candidatosInternos(Requerimiento $requerimiento): array
    {
        $habilidadesRequeridas = $requerimiento->habilidadesTecnicas();
        $postulaciones = $requerimiento->postulaciones->keyBy('fk_persona');

        // Active hires of these people in OTHER requirements (shown in gray: already assigned).
        $contratadoEn = Postulacion::query()
            ->with('requerimiento:id,titulo')
            ->where('estado', Postulacion::ESTADO_CONTRATADO)
            ->where('fk_requerimiento', '!=', $requerimiento->getKey())
            ->whereNotNull('fk_persona')
            ->get()
            ->groupBy('fk_persona')
            ->map(fn ($grupo) => $grupo->map(fn (Postulacion $p): string => (string) $p->requerimiento?->titulo)->filter()->values()->all());

        $candidatos = Empleado::query()
            ->with(['persona', 'rol'])
            ->where('activo', true)
            ->get()
            ->map(function (Empleado $empleado) use ($habilidadesRequeridas, $postulaciones, $contratadoEn): ?array {
                $persona = $empleado->persona;
                $postulacion = $persona ? $postulaciones->get($persona->getKey()) : null;

                // Hired external candidates are listed in their origin tab (CV / LinkedIn), not here.
                if (! $persona || $postulacion?->esExterna()) {
                    return null;
                }

                return [
                    'empleado' => $empleado,
                    'persona' => $persona,
                    'postulacion' => $postulacion,
                    'contratadoEn' => $contratadoEn->get($persona->getKey(), []),
                    ...$this->coincidencia->calcular($habilidadesRequeridas, $persona->habilidadesTecnicas()),
                ];
            })
            ->filter()
            ->values()
            ->all();

        // Internal candidates are always ordered by skills match, then by name.
        usort($candidatos, fn (array $a, array $b): int => $b['porcentaje'] <=> $a['porcentaje']
            ?: strcasecmp($a['persona']->nombre_completo, $b['persona']->nombre_completo));

        return $candidatos;
    }

    /**
     * Build the CV / LinkedIn candidate rows with the same shape as the internal ones.
     *
     * @param  Collection<int, Postulacion>  $postulaciones
     * @return \Illuminate\Support\Collection<int, array<string, mixed>>
     */
    private function candidatosPostulados(Collection $postulaciones, Requerimiento $requerimiento, bool $porCoincidencia = true): \Illuminate\Support\Collection
    {
        $habilidadesRequeridas = $requerimiento->habilidadesTecnicas();

        $candidatos = $postulaciones
            ->map(fn (Postulacion $postulacion): array => [
                'postulacion' => $postulacion,
                'persona' => $postulacion->postulante(),
                ...$this->coincidencia->calcular($habilidadesRequeridas, $postulacion->postulante()?->habilidadesTecnicas() ?? []),
            ])
            ->values()
            ->all();

        if (! $porCoincidencia) {
            // No visible match (LinkedIn): hired first, then the most recent applications.
            usort($candidatos, fn (array $a, array $b): int => [$b['postulacion']->estaContratada(), $b['postulacion']->getKey()]
                <=> [$a['postulacion']->estaContratada(), $a['postulacion']->getKey()]);

            return collect($candidatos);
        }

        return collect($this->ordenarCandidatos($candidatos));
    }

    /**
     * Common order for every pipeline table: hired candidates first, then the
     * best skills match, then alphabetically.
     *
     * @param  array<int, array<string, mixed>>  $candidatos
     * @return array<int, array<string, mixed>>
     */
    private function ordenarCandidatos(array $candidatos): array
    {
        usort($candidatos, function (array $a, array $b): int {
            $contratadoA = $a['postulacion']?->estaContratada() === true;
            $contratadoB = $b['postulacion']?->estaContratada() === true;

            return [$contratadoB, $b['porcentaje']] <=> [$contratadoA, $a['porcentaje']]
                ?: strcasecmp($a['persona']?->nombre_completo ?? '', $b['persona']?->nombre_completo ?? '');
        });

        return $candidatos;
    }

    /**
     * Filter the requirement applications by candidate origin.
     *
     * @param  Collection<int, Postulacion>  $postulaciones
     * @return Collection<int, Postulacion>
     */
    private function postulacionesPorOrigen(Collection $postulaciones, string $origen): Collection
    {
        return $postulaciones
            ->filter(fn (Postulacion $postulacion): bool => $postulacion->origen?->nombre_origen === $origen)
            ->sortByDesc('id')
            ->values();
    }

    /**
     * Data required by the consolidated evaluation panel.
     *
     * @return array<string, mixed>
     */
    private function datosPanel(Requerimiento $requerimiento): array
    {
        $evaluados = $requerimiento->postulaciones
            ->filter(fn (Postulacion $postulacion): bool => in_array(
                $postulacion->estado,
                [Postulacion::ESTADO_EVALUADO, Postulacion::ESTADO_CONTRATADO],
                true
            ))
            ->sortByDesc('id')
            ->values();

        $contratados = $evaluados->where('estado', Postulacion::ESTADO_CONTRATADO)->count();
        $vacantesDisponibles = max(0, (int) $requerimiento->cantidad_vacantes - $contratados);
        $avisoPipeline = $requerimiento->avisoPipelineCerrado();

        return [
            'evaluados' => $evaluados,
            'contratados' => $contratados,
            'vacantesDisponibles' => $vacantesDisponibles,
            'pipelineAbierto' => $avisoPipeline === null,
            'avisoPipeline' => $avisoPipeline,
            'puedeContratar' => $vacantesDisponibles > 0 && $avisoPipeline === null,
            // Roles offered when hiring an external candidate (it becomes an employee).
            'rolesContratacion' => Rol::query()->orderBy('nombre_rol')->get(),
            'rolPorDefecto' => Rol::query()->where('nombre_rol', Rol::COLABORADOR)->value('id'),
        ];
    }

    /**
     * Send the stored CV to n8n and parse the structured candidate data.
     *
     * @return array<string, mixed>
     */
    private function procesarCvConN8n(Requerimiento $requerimiento, string $ruta): array
    {
        $url = config('services.n8n.postulaciones_cv_webhook_url');

        if (! $url) {
            Log::warning('Webhook de n8n para CV no configurado.', [
                'variable' => 'N8N_POSTULACIONES_CV_WEBHOOK_URL',
                'requerimiento_id' => $requerimiento->getKey(),
            ]);

            return [];
        }

        $rutaAbsoluta = Storage::disk(self::DISCO)->path($ruta);

        Log::info('Iniciando llamada a n8n para CV', [
            'requerimiento_id' => $requerimiento->getKey(),
            'archivo_existe' => file_exists($rutaAbsoluta),
        ]);

        try {
            $respuesta = Http::timeout(20)
                ->acceptJson()
                ->attach('data', file_get_contents($rutaAbsoluta) ?: '', basename($ruta))
                ->post($url, [
                    'requerimiento_id' => $requerimiento->getKey(),
                    'titulo' => $requerimiento->titulo,
                    'habilidades_tecnicas' => $requerimiento->habilidadesTecnicas(),
                ]);

            if ($respuesta->failed()) {
                // The body is not logged: it may contain candidate personal data.
                Log::error('Fallo de n8n', [
                    'status' => $respuesta->status(),
                    'requerimiento_id' => $requerimiento->getKey(),
                ]);

                return [];
            }

            Log::info('Respuesta exitosa de n8n', [
                'status' => $respuesta->status(),
                'requerimiento_id' => $requerimiento->getKey(),
            ]);

            return $this->normalizador->extraerCandidatoDesdeRespuesta($respuesta->json());
        } catch (Throwable $excepcion) {
            Log::error('Excepción al conectar con n8n', [
                'requerimiento_id' => $requerimiento->getKey(),
                'tipo' => $excepcion::class,
                'error' => $excepcion->getMessage(),
            ]);

            report($excepcion);

            return [];
        }
    }

    /**
     * Render, store and hash the institutional closing act PDF.
     *
     * @param  Collection<int, Postulacion>  $contratados
     */
    private function generarPdfActa(Requerimiento $requerimiento, ActaContratacion $acta, Collection $contratados): void
    {
        $ruta = 'actas/acta_'.$requerimiento->getKey().'_'.$acta->getKey().'.pdf';
        $codigo = 'ACT-'.str_pad((string) $requerimiento->getKey(), 5, '0', STR_PAD_LEFT);

        $pdf = Pdf::loadView('postulaciones.pdf.acta', [
            'requerimiento' => $requerimiento,
            'acta' => $acta,
            'contratados' => $contratados,
            'codigo' => $codigo,
        ])->setPaper('a4', 'portrait');

        $pdf->setOption('isRemoteEnabled', false);
        $pdf->setOption('isFontSubsettingEnabled', true);

        $contenido = $pdf->output();

        if (! Storage::disk(self::DISCO)->put($ruta, $contenido)) {
            throw new RuntimeException('No se pudo guardar el acta de contratación.');
        }

        $rutaAbsoluta = Storage::disk(self::DISCO)->path($ruta);
        $hashArchivo = hash_file('sha256', $rutaAbsoluta);

        if ($hashArchivo === false) {
            Storage::disk(self::DISCO)->delete($ruta);

            throw new RuntimeException('No se pudo calcular el hash del acta de contratación.');
        }

        $acta->forceFill([
            'ruta_documento' => $ruta,
            'hash_archivo' => $hashArchivo,
        ])->save();
    }
}
