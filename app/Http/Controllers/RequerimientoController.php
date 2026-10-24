<?php

namespace App\Http\Controllers;

use App\Http\Requests\Requerimiento\StoreRequerimientoRequest;
use App\Http\Requests\Requerimiento\UpdateRequerimientoRequest;
use App\Models\Departamento;
use App\Models\Empleado;
use App\Models\FirmaRequerimiento;
use App\Models\Modalidad;
use App\Models\Requerimiento;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RequerimientoController extends Controller
{
    /**
     * Display the requirements listing.
     */
    public function index(): View
    {
        $requerimientos = Requerimiento::query()
            ->with(['departamento', 'modalidad', 'empleado.persona', 'firmas'])
            ->orderByDesc('id')
            ->paginate(10);

        return view('requerimientos.index', compact('requerimientos'));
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
    public function destroy(Requerimiento $requerimiento): RedirectResponse
    {
        $this->asegurarEditable($requerimiento);

        $requerimiento->delete();

        return redirect()
            ->route('requerimientos.index')
            ->with('success', 'Requerimiento eliminado correctamente.');
    }

    /**
     * Sign the requirement with an immutable SHA-256 hash.
     */
    public function aprobar(Request $request, Requerimiento $requerimiento): RedirectResponse
    {
        $this->asegurarEditable($requerimiento);

        DB::transaction(function () use ($request, $requerimiento): void {
            $bloqueado = Requerimiento::query()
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
        });

        return redirect()
            ->route('requerimientos.show', $requerimiento)
            ->with('success', 'Requerimiento aprobado y firmado digitalmente.');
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
            'n8nWebhookUrl' => config('services.n8n.requerimientos_webhook_url'),
        ];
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
