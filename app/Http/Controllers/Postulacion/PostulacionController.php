<?php

namespace App\Http\Controllers\Postulacion;

use App\Http\Controllers\Controller;
use App\Http\Requests\Postulacion\GenerarActaRequest;
use App\Http\Requests\Postulacion\SubirCvRequest;
use App\Models\ActaContratacion;
use App\Models\Empleado;
use App\Models\OrigenCandidato;
use App\Models\Persona;
use App\Models\Postulacion;
use App\Models\Requerimiento;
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

    /**
     * Display the requirements directory for the recruitment pipeline.
     */
    public function index(Request $request): View
    {
        $estado = (string) $request->query('estado', 'todos');

        if (! in_array($estado, ['todos', 'firmado', 'completo'], true)) {
            $estado = 'todos';
        }

        $requerimientos = Requerimiento::query()
            ->with(['empleado.persona', 'departamento', 'modalidad'])
            ->withCount('postulaciones')
            ->withCount('postulacionesContratadas')
            ->when($estado !== 'todos', fn ($query) => $query->where('estado', $estado))
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        return view('postulaciones.index', [
            'requerimientos' => $requerimientos,
            'estado' => $estado,
        ]);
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
            'postulaciones.origen',
        ]);

        $internos = $this->candidatosInternos($requerimiento);
        $postulaciones = $requerimiento->postulaciones;

        $cvs = $this->postulacionesPorOrigen($postulaciones, OrigenCandidato::CV);
        $linkedin = $this->postulacionesPorOrigen($postulaciones, OrigenCandidato::LINKEDIN);

        $panel = $this->datosPanel($requerimiento);

        return view('postulaciones.show', [
            'requerimiento' => $requerimiento,
            'acta' => $this->actaExistente($requerimiento),
            'internos' => $internos,
            'cvs' => $cvs,
            'linkedin' => $linkedin,
            'tecnicas' => $requerimiento->habilidadesTecnicas(),
            'blandas' => $requerimiento->habilidadesBlandas(),
            ...$panel,
        ]);
    }

    /**
     * Refresh the consolidated panel of evaluated and hired candidates.
     */
    public function evaluados(Requerimiento $requerimiento): View
    {
        $requerimiento->load(['postulaciones.persona', 'postulaciones.origen']);

        return view('postulaciones.partials.evaluados-contenido', [
            'requerimiento' => $requerimiento,
            ...$this->datosPanel($requerimiento),
        ]);
    }

    /**
     * Register an active internal employee as an evaluated candidate.
     */
    public function avanzarInterno(Requerimiento $requerimiento, Empleado $empleado): RedirectResponse
    {
        if ($aviso = $this->avisoPipelineCerrado($requerimiento)) {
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
        if ($aviso = $this->avisoPipelineCerrado($requerimiento)) {
            return back()->with('warning', $aviso);
        }

        $archivo = $request->file('cv');
        $ruta = $archivo->store('curriculums', self::DISCO);

        if (! $ruta) {
            return back()->with('error', 'No se pudo almacenar el currículum.');
        }

        try {
            $candidato = $this->normalizarCandidato(
                $this->procesarCvConN8n($requerimiento, $ruta)
            );

            DB::transaction(function () use ($candidato, $requerimiento, $ruta): void {
                $persona = Persona::create([
                    'nombres' => $candidato['nombres'],
                    'apellidos' => $candidato['apellidos'],
                    'celular' => $candidato['celular'],
                    'correo' => $candidato['correo'],
                    'habilidades' => $candidato['habilidades'],
                ]);

                Postulacion::create([
                    'fk_persona' => $persona->getKey(),
                    'fk_requerimiento' => $requerimiento->getKey(),
                    'fk_origen' => OrigenCandidato::idPorNombre(OrigenCandidato::CV),
                    'doc_solicitud' => $ruta,
                    'fec_postulacion' => now()->toDateString(),
                    'estado' => Postulacion::ESTADO_INICIAL,
                ]);
            });
        } catch (Throwable $excepcion) {
            Storage::disk(self::DISCO)->delete($ruta);

            report($excepcion);

            return back()->with('error', 'No se pudo registrar el currículum. Intenta nuevamente.');
        }

        return back()->with('success', 'Currículum cargado y candidato registrado correctamente.');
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
     * Scan LinkedIn through n8n and register the returned profiles.
     */
    public function escanearLinkedin(Requerimiento $requerimiento): RedirectResponse
    {
        if ($aviso = $this->avisoPipelineCerrado($requerimiento)) {
            return back()->with('warning', $aviso);
        }

        $url = config('services.n8n.postulaciones_linkedin_webhook_url');

        if (! $url) {
            return back()->with('warning', 'Configura el webhook de n8n para escanear candidatos de LinkedIn.');
        }

        try {
            $respuesta = Http::timeout(20)
                ->acceptJson()
                ->post($url, [
                    'requerimiento_id' => $requerimiento->getKey(),
                    'titulo' => $requerimiento->titulo,
                    'habilidades_tecnicas' => $requerimiento->habilidadesTecnicas(),
                    'limite' => 5,
                ]);

            $candidatos = $respuesta->successful()
                ? $this->extraerListaCandidatos($respuesta->json())
                : [];
        } catch (Throwable $excepcion) {
            report($excepcion);

            return back()->with('error', 'No se pudo conectar con el escáner de LinkedIn.');
        }

        if (count($candidatos) === 0) {
            return back()->with('warning', 'El escáner no devolvió candidatos para el perfil solicitado.');
        }

        $registrados = 0;

        DB::transaction(function () use ($candidatos, $requerimiento, &$registrados): void {
            $origenId = OrigenCandidato::idPorNombre(OrigenCandidato::LINKEDIN);

            foreach (array_slice($candidatos, 0, 5) as $datos) {
                $candidato = $this->normalizarCandidato($this->extraerCandidatoDesdeRespuesta($datos));

                if ($candidato['nombres'] === 'desconocido' && $candidato['apellidos'] === 'desconocido' && $candidato['enlace_perfil'] === null) {
                    continue;
                }

                if ($candidato['enlace_perfil'] !== null && Postulacion::query()
                    ->where('fk_requerimiento', $requerimiento->getKey())
                    ->where('enlace_perfil', $candidato['enlace_perfil'])
                    ->exists()) {
                    continue;
                }

                $persona = Persona::create([
                    'nombres' => $candidato['nombres'],
                    'apellidos' => $candidato['apellidos'],
                    'celular' => $candidato['celular'],
                    'correo' => $candidato['correo'],
                    'habilidades' => $candidato['habilidades'],
                ]);

                Postulacion::create([
                    'fk_persona' => $persona->getKey(),
                    'fk_requerimiento' => $requerimiento->getKey(),
                    'fk_origen' => $origenId,
                    'enlace_perfil' => $candidato['enlace_perfil'],
                    'fec_postulacion' => now()->toDateString(),
                    'estado' => Postulacion::ESTADO_INICIAL,
                ]);

                $registrados++;
            }
        });

        if ($registrados === 0) {
            return back()->with('warning', 'Los perfiles encontrados ya estaban registrados en este requerimiento.');
        }

        return back()->with('success', $registrados.' candidato(s) de LinkedIn registrado(s) correctamente.');
    }

    /**
     * Toggle a candidate between the initial and evaluated stages.
     */
    public function cambiarEstado(Request $request, Postulacion $postulacion): JsonResponse|RedirectResponse
    {
        if ($postulacion->estaContratada()) {
            $mensaje = 'Un candidato contratado no puede degradarse.';

            return $request->expectsJson()
                ? response()->json(['message' => $mensaje], 422)
                : back()->with('error', $mensaje);
        }

        if ($aviso = $this->avisoPipelineCerrado($postulacion->requerimiento)) {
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
    public function contratar(Request $request, Postulacion $postulacion): RedirectResponse
    {
        // The transaction returns a warning message when the hire cannot proceed.
        $aviso = DB::transaction(function () use ($postulacion): ?string {
            $requerimiento = Requerimiento::query()
                ->lockForUpdate()
                ->findOrFail($postulacion->fk_requerimiento);

            if ($aviso = $this->avisoPipelineCerrado($requerimiento)) {
                return $aviso;
            }

            // Re-read the application under the lock to avoid acting on stale state.
            $postulacion = Postulacion::query()
                ->lockForUpdate()
                ->findOrFail($postulacion->getKey());

            if ($postulacion->estaContratada()) {
                return 'El candidato ya fue contratado.';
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

            $postulacion->update(['estado' => Postulacion::ESTADO_CONTRATADO]);

            if (($contratados + 1) >= $requerimiento->cantidad_vacantes) {
                $requerimiento->update(['estado' => 'completo']);
            }

            return null;
        });

        if ($aviso !== null) {
            return back()->with('warning', $aviso);
        }

        return back()->with('success', 'Candidato contratado. El requerimiento se actualizó según las vacantes cubiertas.');
    }

    /**
     * Generate the institutional closing act with a SHA-256 signature.
     */
    public function generarActa(GenerarActaRequest $request, Requerimiento $requerimiento): StreamedResponse
    {
        abort_unless($requerimiento->estaCompleto(), 422, 'El acta solo puede generarse cuando el requerimiento está completo.');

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
            $this->generarPdfActa($requerimiento, $acta, $this->contratadosDe($requerimiento));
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
            $contratados->map(fn (Postulacion $postulacion): string => $postulacion->getKey().':'.$postulacion->persona?->nombre_completo)->implode(','),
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
            ->with(['persona', 'origen'])
            ->where('estado', Postulacion::ESTADO_CONTRATADO)
            ->orderBy('id')
            ->get();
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
     * Warning message when the pipeline is closed for the requirement, or null when it is open.
     * The pipeline only accepts changes while the requirement is signed and has open vacancies.
     */
    private function avisoPipelineCerrado(Requerimiento $requerimiento): ?string
    {
        return match ($requerimiento->estado) {
            'firmado' => null,
            'completo' => 'El requerimiento ya cubrió todas sus vacantes. El proceso de postulación está cerrado.',
            default => 'El requerimiento aún no está firmado. Debe aprobarse y firmarse antes de registrar postulaciones.',
        };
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
        $totalRequeridas = count($habilidadesRequeridas);
        $normalizadasRequeridas = array_map(
            fn (string $habilidad): string => mb_strtolower(trim($habilidad)),
            $habilidadesRequeridas
        );

        $postulaciones = $requerimiento->postulaciones->keyBy('fk_persona');

        $candidatos = Empleado::query()
            ->with(['persona', 'rol'])
            ->where('activo', true)
            ->get()
            ->map(function (Empleado $empleado) use ($totalRequeridas, $habilidadesRequeridas, $postulaciones): ?array {
                $persona = $empleado->persona;

                if (! $persona) {
                    return null;
                }

                $tecnicas = $persona->habilidadesTecnicas();
                $blandas = $persona->habilidadesBlandas();
                $normalizadasPersona = array_map(
                    fn (string $habilidad): string => mb_strtolower(trim($habilidad)),
                    $tecnicas
                );

                $coincidencias = array_values(array_filter(
                    $habilidadesRequeridas,
                    fn (string $habilidad): bool => in_array(mb_strtolower(trim($habilidad)), $normalizadasPersona, true)
                ));

                $porcentaje = $totalRequeridas > 0
                    ? (int) round((count($coincidencias) / $totalRequeridas) * 100)
                    : 0;

                return [
                    'empleado' => $empleado,
                    'persona' => $persona,
                    'tecnicas' => $tecnicas,
                    'blandas' => $blandas,
                    'coincidencias' => $coincidencias,
                    'porcentaje' => $porcentaje,
                    'postulacion' => $postulaciones->get($persona->getKey()),
                ];
            })
            ->filter()
            ->values()
            ->all();

        usort($candidatos, function (array $a, array $b): int {
            $comparacion = $b['porcentaje'] <=> $a['porcentaje'];

            return $comparacion !== 0
                ? $comparacion
                : strcasecmp($a['persona']->nombre_completo, $b['persona']->nombre_completo);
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
        $avisoPipeline = $this->avisoPipelineCerrado($requerimiento);

        return [
            'evaluados' => $evaluados,
            'contratados' => $contratados,
            'vacantesDisponibles' => $vacantesDisponibles,
            'pipelineAbierto' => $avisoPipeline === null,
            'avisoPipeline' => $avisoPipeline,
            'puedeContratar' => $vacantesDisponibles > 0 && $avisoPipeline === null,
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

            return $this->extraerCandidatoDesdeRespuesta($respuesta->json());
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
     * Normalize any candidate payload coming from the request or n8n.
     *
     * @param  array<string, mixed>  $datos
     * @return array{nombres: string, apellidos: string, celular: ?string, correo: ?string, enlace_perfil: ?string, habilidades: array{tecnicas: list<string>, blandas: list<string>}}
     */
    private function normalizarCandidato(array $datos): array
    {
        $habilidades = $datos['habilidades'] ?? [];

        $tecnicas = data_get($habilidades, 'tecnicas')
            ?? $datos['habilidades_tecnicas']
            ?? [];
        $blandas = data_get($habilidades, 'blandas')
            ?? $datos['habilidades_blandas']
            ?? [];

        $nombres = trim((string) ($datos['nombres'] ?? $datos['nombre'] ?? $datos['name'] ?? ''));
        $apellidos = trim((string) ($datos['apellidos'] ?? $datos['apellido'] ?? ''));

        return [
            'nombres' => $nombres !== '' ? $nombres : 'desconocido',
            'apellidos' => $apellidos !== '' ? $apellidos : 'desconocido',
            'celular' => $this->textoONulo($datos['celular'] ?? $datos['telefono'] ?? $datos['phone'] ?? null),
            'correo' => $this->textoONulo($datos['correo'] ?? $datos['email'] ?? null),
            'enlace_perfil' => $this->textoONulo($datos['enlace_perfil'] ?? $datos['linkedin'] ?? $datos['url'] ?? null),
            'habilidades' => [
                'tecnicas' => $this->normalizarHabilidades($tecnicas),
                'blandas' => $this->normalizarHabilidades($blandas),
            ],
        ];
    }

    /**
     * Extract one candidate from a potentially wrapped n8n response.
     *
     * @return array<string, mixed>
     */
    private function extraerCandidatoDesdeRespuesta(mixed $payload): array
    {
        if (is_string($payload)) {
            $decodificado = json_decode($payload, true);

            if (json_last_error() === JSON_ERROR_NONE && is_array($decodificado)) {
                return $this->extraerCandidatoDesdeRespuesta($decodificado);
            }

            return [];
        }

        if (! is_array($payload)) {
            return [];
        }

        foreach (['candidato', 'persona', 'data', 'output', 'response', 'resultado'] as $clave) {
            if (isset($payload[$clave])) {
                $candidato = $this->extraerCandidatoDesdeRespuesta($payload[$clave]);

                if ($candidato !== []) {
                    return $candidato;
                }
            }
        }

        if (isset($payload['text']) || isset($payload['output']) || isset($payload['content'])) {
            return $this->extraerCandidatoDesdeRespuesta($payload['text'] ?? $payload['output'] ?? $payload['content']);
        }

        return $payload;
    }

    /**
     * Extract a bounded list of candidates from an n8n response.
     *
     * @return array<int, array<string, mixed>>
     */
    private function extraerListaCandidatos(mixed $payload): array
    {
        if (is_string($payload)) {
            $payload = json_decode($payload, true);
        }

        if (! is_array($payload)) {
            return [];
        }

        if (array_is_list($payload)) {
            return array_values(array_filter($payload, 'is_array'));
        }

        foreach (['candidatos', 'perfiles', 'data', 'results', 'items', 'output'] as $clave) {
            if (isset($payload[$clave])) {
                $lista = $this->extraerListaCandidatos($payload[$clave]);

                if ($lista !== []) {
                    return $lista;
                }
            }
        }

        return [];
    }

    /**
     * @return list<string>
     */
    private function normalizarHabilidades(mixed $habilidades): array
    {
        if (is_string($habilidades)) {
            $decodificadas = json_decode($habilidades, true);

            if (json_last_error() === JSON_ERROR_NONE && is_array($decodificadas)) {
                $habilidades = $decodificadas;
            } else {
                $habilidades = explode(',', $habilidades);
            }
        }

        if (! is_array($habilidades)) {
            return [];
        }

        return collect($habilidades)
            ->filter(fn (mixed $habilidad): bool => is_string($habilidad) && trim($habilidad) !== '')
            ->map(fn (string $habilidad): string => trim($habilidad))
            ->unique()
            ->values()
            ->all();
    }

    private function textoONulo(mixed $valor): ?string
    {
        if (! is_scalar($valor)) {
            return null;
        }

        $texto = trim((string) $valor);

        return $texto !== '' ? $texto : null;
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
            throw new \RuntimeException('No se pudo guardar el acta de contratación.');
        }

        $rutaAbsoluta = Storage::disk(self::DISCO)->path($ruta);
        $hashArchivo = hash_file('sha256', $rutaAbsoluta);

        if ($hashArchivo === false) {
            Storage::disk(self::DISCO)->delete($ruta);

            throw new \RuntimeException('No se pudo calcular el hash del acta de contratación.');
        }

        $acta->forceFill([
            'ruta_documento' => $ruta,
            'hash_archivo' => $hashArchivo,
        ])->save();
    }
}
