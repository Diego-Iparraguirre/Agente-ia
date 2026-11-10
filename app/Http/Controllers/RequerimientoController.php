<?php

namespace App\Http\Controllers;

use App\Http\Requests\Requerimiento\AprobarRequerimientoRequest;
use App\Http\Requests\Requerimiento\StoreRequerimientoRequest;
use App\Http\Requests\Requerimiento\UpdateRequerimientoRequest;
use App\Models\Departamento;
use App\Models\Empleado;
use App\Models\FirmaRequerimiento;
use App\Models\Modalidad;
use App\Models\Requerimiento;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class RequerimientoController extends Controller
{
    /**
     * Private disk where signed PDFs are stored (not reachable through /storage).
     */
    private const DISCO = 'local';

    /**
     * Legacy disk used before PDFs were moved to private storage.
     */
    private const DISCO_LEGADO = 'public';

    /**
     * Display the requirements listing.
     */
    public function index(Request $request): View
    {
        $filtros = $this->filtrosListado($request);

        $requerimientos = Requerimiento::query()
            ->with(['departamento', 'modalidad', 'empleado.persona', 'firmas'])
            ->when($filtros['q'] !== '', function (Builder $query) use ($filtros): void {
                // Every word must appear in the title or in the recruiter's names / surnames.
                foreach (preg_split('/\s+/u', $filtros['q']) ?: [] as $palabra) {
                    $patron = '%'.addcslashes($palabra, '%_\\').'%';

                    $query->where(fn (Builder $q) => $q
                        ->where('titulo', 'like', $patron)
                        ->orWhereHas('empleado.persona', fn (Builder $persona) => $persona
                            ->where('nombres', 'like', $patron)
                            ->orWhere('apellidos', 'like', $patron)));
                }
            })
            ->when($filtros['estado'] !== 'todos', fn (Builder $query) => $query->where('estado', $filtros['estado']))
            ->when($filtros['departamento'] !== null, fn (Builder $query) => $query->where('fk_departamento', $filtros['departamento']))
            ->when($filtros['desde'] !== null, fn (Builder $query) => $query->whereDate('fecha_limite', '>=', $filtros['desde']))
            ->when($filtros['hasta'] !== null, fn (Builder $query) => $query->whereDate('fecha_limite', '<=', $filtros['hasta']))
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return view('requerimientos.index', [
            'requerimientos' => $requerimientos,
            'filtros' => $filtros,
            'departamentos' => Departamento::query()->orderBy('nombre_departamento')->get(),
            'hayFiltros' => $filtros['q'] !== ''
                || $filtros['estado'] !== 'todos'
                || $filtros['departamento'] !== null
                || $filtros['desde'] !== null
                || $filtros['hasta'] !== null,
        ]);
    }

    /**
     * Sanitized, cumulative filters of the requirements listing.
     *
     * @return array{q: string, estado: string, departamento: ?int, desde: ?string, hasta: ?string}
     */
    private function filtrosListado(Request $request): array
    {
        $estado = (string) $request->query('estado', 'todos');
        $departamento = (int) $request->query('departamento');
        $fecha = fn (string $clave): ?string => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->query($clave))
            ? (string) $request->query($clave)
            : null;

        return [
            'q' => mb_substr(trim((string) $request->query('q')), 0, 100),
            'estado' => in_array($estado, ['todos', 'pendiente', 'firmado', 'completo', 'finalizado'], true) ? $estado : 'todos',
            'departamento' => $departamento > 0 ? $departamento : null,
            'desde' => $fecha('desde'),
            'hasta' => $fecha('hasta'),
        ];
    }

    /**
     * Show the form for creating a new requirement.
     */
    public function create(): View
    {
        return view('requerimientos.create', [
            'requerimiento' => null,
            ...$this->opcionesFormulario(),
        ]);
    }

    /**
     * Store a newly created requirement in storage.
     */
    public function store(StoreRequerimientoRequest $request): RedirectResponse
    {
        $requerimiento = Requerimiento::create($this->datosDesdeRequest($request->validated()));

        return redirect()
            ->route('requerimientos.show', $requerimiento)
            ->with('success', 'Requerimiento creado correctamente en estado pendiente.');
    }

    /**
     * Proxy the profile assistant chat to n8n (Chat Trigger).
     * The webhook URL stays on the server and the route is limited to plans with agents.
     */
    public function asistente(Request $request): Response|JsonResponse
    {
        $datos = $request->validate([
            'action' => ['nullable', 'string', 'max:30'],
            'sessionId' => ['required', 'string', 'max:100'],
            'chatInput' => ['required', 'string', 'max:2000'],
        ]);

        $url = config('services.n8n.requerimientos_webhook_url');

        if (! $url) {
            return response()->json(['message' => 'El asistente de perfiles no está configurado.'], 503);
        }

        try {
            $respuesta = Http::timeout(60)
                ->acceptJson()
                ->post($url, [
                    'action' => $datos['action'] ?? 'sendMessage',
                    'sessionId' => $datos['sessionId'],
                    'chatInput' => $datos['chatInput'],
                ]);
        } catch (Throwable $excepcion) {
            report($excepcion);

            return response()->json(['message' => 'No se pudo contactar al asistente. Verifica que n8n esté en ejecución.'], 502);
        }

        // The n8n body is returned as is: the view already parses its different shapes.
        return response($respuesta->body(), $respuesta->status())
            ->header('Content-Type', $respuesta->header('Content-Type') ?: 'application/json');
    }

    /**
     * Display the requirement as a corporate document.
     */
    public function show(Requerimiento $requerimiento): View
    {
        $requerimiento->load([
            'departamento',
            'modalidad',
            'empleado.persona',
            'empleado.rol',
            'firmas.user',
        ]);

        $firma = $requerimiento->firmas->sortByDesc('id')->first();

        return view('requerimientos.show', compact('requerimiento', 'firma'));
    }

    /**
     * Download the signed PDF document.
     */
    public function descargarPdf(Requerimiento $requerimiento): StreamedResponse
    {
        $ruta = $requerimiento->ruta_documento;
        $disco = $ruta ? $this->discoDelArchivo($ruta) : null;

        if (! $requerimiento->estaFirmado() || $disco === null) {
            abort(404, 'El documento PDF no está disponible.');
        }

        return Storage::disk($disco)->download(
            $ruta,
            'requerimiento_'.$requerimiento->getKey().'.pdf',
            ['Content-Type' => 'application/pdf']
        );
    }

    /**
     * Public verification page for a signed requirement.
     */
    public function verificar(string $hash): View
    {
        $firma = FirmaRequerimiento::query()
            ->with([
                'requerimiento.empleado.persona',
                'requerimiento.empleado.rol',
                'requerimiento.departamento',
                'requerimiento.modalidad',
                'user',
            ])
            ->where('hash', $hash)
            ->first();

        return view('requerimientos.verificar', [
            'firma' => $firma,
            'hashConsultado' => $hash,
        ]);
    }

    /**
     * Show the form for editing the specified requirement.
     */
    public function edit(Requerimiento $requerimiento): View
    {
        $this->asegurarEditable($requerimiento);

        return view('requerimientos.edit', [
            'requerimiento' => $requerimiento,
            ...$this->opcionesFormulario(),
        ]);
    }

    /**
     * Update the specified requirement in storage.
     */
    public function update(UpdateRequerimientoRequest $request, Requerimiento $requerimiento): RedirectResponse
    {
        $this->asegurarEditable($requerimiento);

        $requerimiento->update($this->datosDesdeRequest($request->validated()));

        return redirect()
            ->route('requerimientos.show', $requerimiento)
            ->with('success', 'Requerimiento actualizado correctamente.');
    }

    /**
     * Remove the specified requirement from storage.
     */
    public function destroy(Request $request, Requerimiento $requerimiento): RedirectResponse
    {
        abort_unless($request->user()?->esAdmin() === true, 403, 'Solo un administrador puede eliminar requerimientos.');

        $this->asegurarEditable($requerimiento);

        auditar('requerimiento.eliminado', 'Eliminó el requerimiento pendiente «'.$requerimiento->titulo.'»', $requerimiento);

        $requerimiento->delete();

        return redirect()
            ->route('requerimientos.index')
            ->with('success', 'Requerimiento eliminado correctamente.');
    }

    /**
     * Sign the requirement with an immutable SHA-256 hash.
     */
    public function aprobar(AprobarRequerimientoRequest $request, Requerimiento $requerimiento): RedirectResponse
    {
        $this->asegurarEditable($requerimiento);

        DB::transaction(function () use ($request, $requerimiento): void {
            $bloqueado = Requerimiento::query()
                ->with(['empleado.persona', 'empleado.rol', 'departamento', 'modalidad'])
                ->lockForUpdate()
                ->findOrFail($requerimiento->getKey());

            if ($bloqueado->estaFirmado()) {
                abort(403, 'Este requerimiento ya fue firmado y no puede aprobarse nuevamente.');
            }

            $fechaFirma = now();

            $cadena = implode('|', [
                $bloqueado->getKey(),
                $bloqueado->titulo,
                $bloqueado->cantidad_vacantes,
                $bloqueado->fecha_limite?->format('Y-m-d') ?? '',
                $bloqueado->fk_departamento,
                $bloqueado->fk_empleado,
                json_encode($bloqueado->detalles ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}',
                $request->user()->getKey(),
                $request->ip(),
                $fechaFirma->toIso8601String(),
            ]);

            $firma = new FirmaRequerimiento([
                'fk_requerimiento' => $bloqueado->getKey(),
                'fk_user' => $request->user()->getKey(),
                'hash' => hash('sha256', $cadena),
                'ip_origen' => $request->ip(),
            ]);

            $firma->created_at = $fechaFirma;
            $firma->save();

            $bloqueado->update(['estado' => 'firmado']);

            $firma->setRelation('requerimiento', $bloqueado);
            $firma->load('user');

            $this->generarPdfFirmado($bloqueado, $firma);
        });

        auditar('requerimiento.firmado', 'Firmó digitalmente el requerimiento «'.$requerimiento->titulo.'» (REQ-'.str_pad((string) $requerimiento->getKey(), 5, '0', STR_PAD_LEFT).')', $requerimiento);

        return redirect()
            ->route('requerimientos.show', $requerimiento)
            ->with('success', 'Requerimiento aprobado y firmado digitalmente. El PDF institucional ya está disponible.');
    }

    /**
     * Render, store and hash the institutional PDF for a signed requirement.
     */
    private function generarPdfFirmado(Requerimiento $requerimiento, FirmaRequerimiento $firma): void
    {
        $ruta = 'requerimientos/requerimiento_'.$requerimiento->getKey().'.pdf';
        $codigo = 'REQ-'.str_pad((string) $requerimiento->getKey(), 5, '0', STR_PAD_LEFT);

        try {
            $pdf = Pdf::loadView('requerimientos.pdf', [
                'requerimiento' => $requerimiento,
                'firma' => $firma,
                'codigo' => $codigo,
            ])->setPaper('a4', 'portrait');

            $pdf->setOption('isRemoteEnabled', false);
            $pdf->setOption('isFontSubsettingEnabled', true);

            $contenido = $pdf->output();

            if (! Storage::disk(self::DISCO)->put($ruta, $contenido)) {
                throw new \RuntimeException('No se pudo guardar el PDF del requerimiento.');
            }

            $rutaAbsoluta = Storage::disk(self::DISCO)->path($ruta);
            $hashArchivo = hash_file('sha256', $rutaAbsoluta);

            if ($hashArchivo === false) {
                throw new \RuntimeException('No se pudo calcular el hash del archivo PDF.');
            }

            $firma->forceFill(['hash_archivo' => $hashArchivo])->save();
            $requerimiento->forceFill(['ruta_documento' => $ruta])->save();
        } catch (Throwable $excepcion) {
            Storage::disk(self::DISCO)->delete($ruta);

            throw $excepcion;
        }
    }

    /**
     * Build the state payload stored in the requirement.
     *
     * @param  array<string, mixed>  $datos
     * @return array<string, mixed>
     */
    private function datosDesdeRequest(array $datos): array
    {
        return [
            'titulo' => $datos['titulo'],
            'fecha_limite' => $datos['fecha_limite'] ?? null,
            'fk_empleado' => $datos['fk_reclutador'],
            'detalles' => [
                'habilidades_tecnicas' => $this->normalizarHabilidades($datos['habilidades_tecnicas'] ?? []),
                'habilidades_blandas' => $this->normalizarHabilidades($datos['habilidades_blandas'] ?? []),
            ],
            'estado' => 'pendiente',
            'cantidad_vacantes' => $datos['cantidad_vacantes'],
            'fk_departamento' => $datos['fk_departamento'],
            'fk_modalidad' => $datos['fk_modalidad'],
        ];
    }

    /**
     * Normalize a skill list coming from an array or a comma separated string.
     *
     * @return list<string>
     */
    private function normalizarHabilidades(mixed $habilidades): array
    {
        if (is_string($habilidades)) {
            $habilidades = explode(',', $habilidades);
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

    /**
     * Data required by the create and edit selectors.
     *
     * @return array<string, mixed>
     */
    private function opcionesFormulario(): array
    {
        $empleados = Empleado::query()
            ->reclutadores()
            ->with(['persona', 'rol'])
            ->get()
            ->sortBy(fn (Empleado $empleado): string => mb_strtolower(
                trim(($empleado->persona?->apellidos ?? '').' '.($empleado->persona?->nombres ?? ''))
            ))
            ->values();

        return [
            'departamentos' => Departamento::query()->orderBy('nombre_departamento')->get(),
            'modalidades' => Modalidad::query()->orderBy('nombre_modalidad')->get(),
            'empleados' => $empleados,
            // The browser talks to the Laravel proxy, never to n8n directly.
            'n8nWebhookUrl' => config('services.n8n.requerimientos_webhook_url') ? route('requerimientos.asistente') : null,
            'agentesDisponibles' => request()->user()?->tieneAgentes() === true,
        ];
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
     * Abort when a requirement has been signed or is no longer a draft.
     */
    private function asegurarEditable(Requerimiento $requerimiento): void
    {
        if ($requerimiento->estaFirmado()) {
            abort(403, 'Este requerimiento ya fue firmado y no puede modificarse.');
        }
    }
}
