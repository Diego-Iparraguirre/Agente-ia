<?php

namespace App\Http\Controllers\Empleado;

use App\Http\Controllers\Controller;
use App\Http\Requests\Empleado\StoreEmpleadoRequest;
use App\Http\Requests\Empleado\UpdateEmpleadoRequest;
use App\Models\Empleado;
use App\Models\Persona;
use App\Models\Requerimiento;
use App\Models\Rol;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class EmpleadoController extends Controller
{
    /**
     * Display the employees listing with cumulative filters.
     */
    public function index(Request $request): View
    {
        // The directory opens on active employees.
        $estado = (string) $request->query('estado', 'activo');

        if (! in_array($estado, ['todos', 'activo', 'inactivo'], true)) {
            $estado = 'activo';
        }

        $rolSeleccionado = $request->filled('rol') ? (int) $request->query('rol') : null;

        if ($rolSeleccionado === 0) {
            $rolSeleccionado = null;
        }

        $busqueda = mb_substr(trim((string) $request->query('q')), 0, 100);
        $soloIncompletos = $request->boolean('incompletos');
        $idsIncompletos = $this->idsEmpleadosIncompletos();

        $empleados = Empleado::query()
            ->with(['persona.candidatoOrigen', 'rol'])
            ->when($busqueda !== '', function ($query) use ($busqueda): void {
                // Every word must appear in the names or surnames.
                foreach (preg_split('/\s+/u', $busqueda) ?: [] as $palabra) {
                    $patron = '%'.addcslashes($palabra, '%_\\').'%';

                    $query->whereHas('persona', fn ($persona) => $persona
                        ->where('nombres', 'like', $patron)
                        ->orWhere('apellidos', 'like', $patron));
                }
            })
            ->when($soloIncompletos, fn ($query) => $query->whereIn('id', $idsIncompletos))
            ->when($estado === 'activo', fn ($query) => $query->where('activo', true))
            ->when($estado === 'inactivo', fn ($query) => $query->where('activo', false))
            ->when($rolSeleccionado !== null, fn ($query) => $query->where('fk_rol', $rolSeleccionado))
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return view('empleados.index', [
            'empleados' => $empleados,
            'roles' => $this->roles(),
            'estado' => $estado,
            'rolSeleccionado' => $rolSeleccionado,
            'busqueda' => $busqueda,
            'soloIncompletos' => $soloIncompletos,
            'totalIncompletos' => count($idsIncompletos),
        ]);
    }

    /**
     * Active employees whose mandatory data is missing (typically recently hired
     * external candidates). Evaluated in PHP: the JSON skills rule is not portable in SQL.
     *
     * @return list<int>
     */
    private function idsEmpleadosIncompletos(): array
    {
        return Empleado::query()
            ->with('persona')
            ->where('activo', true)
            ->get()
            ->filter(fn (Empleado $empleado): bool => $empleado->persona === null || ! $empleado->persona->estaCompleta())
            ->map(fn (Empleado $empleado): int => (int) $empleado->getKey())
            ->values()
            ->all();
    }

    /**
     * Show the form for creating a new employee.
     */
    public function create(): View
    {
        return view('empleados.create', [
            'empleado' => null,
            'roles' => $this->roles(),
        ]);
    }

    /**
     * Store a newly created employee and its person atomically.
     */
    public function store(StoreEmpleadoRequest $request): RedirectResponse
    {
        $empleado = DB::transaction(function () use ($request): Empleado {
            $datos = $request->validated();

            $persona = Persona::create([
                'nombres' => $datos['nombres'],
                'apellidos' => $datos['apellidos'],
                'celular' => $datos['celular'],
                'correo' => $datos['correo'] ?? null,
                'habilidades' => $this->habilidadesDesdeRequest($datos),
            ]);

            return Empleado::create([
                'fk_persona' => $persona->getKey(),
                'fk_rol' => $datos['fk_rol'],
                'fec_incorporacion' => now()->toDateString(),
                'activo' => true,
            ]);
        });

        return redirect()
            ->route('empleados.show', $empleado)
            ->with('success', 'Empleado registrado correctamente.');
    }

    /**
     * Display the institutional profile of the employee.
     */
    public function show(Request $request, Empleado $empleado): View
    {
        $empleado->load(['persona', 'rol']);

        return view('empleados.show', [
            'empleado' => $empleado,
            'persona' => $empleado->persona,
            ...$this->contextoRequerimiento($request),
        ]);
    }

    /**
     * Show the profile of a person, including candidates without an employee record.
     */
    public function showPersona(Request $request, Persona $persona): View
    {
        $persona->load('empleado.rol');

        return view('empleados.show', [
            'empleado' => $persona->empleado,
            'persona' => $persona,
            ...$this->contextoRequerimiento($request),
        ]);
    }

    /**
     * Requirement used to highlight matching skills when the profile is opened
     * from the recruitment pipeline (?from=postulaciones&requerimiento={id}).
     *
     * @return array{requerimientoContexto: ?Requerimiento, habilidadesRequeridas: ?list<string>}
     */
    private function contextoRequerimiento(Request $request): array
    {
        $requerimiento = $request->query('from') === 'postulaciones' && ctype_digit((string) $request->query('requerimiento'))
            ? Requerimiento::query()->find((int) $request->query('requerimiento'))
            : null;

        return [
            'requerimientoContexto' => $requerimiento,
            'habilidadesRequeridas' => $requerimiento?->habilidadesTecnicas(),
        ];
    }

    /**
     * Show the form for editing the specified employee.
     */
    public function edit(Empleado $empleado): View
    {
        $empleado->load(['persona', 'rol']);

        return view('empleados.edit', [
            'empleado' => $empleado,
            'roles' => $this->roles(),
        ]);
    }

    /**
     * Update the person and employee records atomically.
     */
    public function update(UpdateEmpleadoRequest $request, Empleado $empleado): RedirectResponse
    {
        DB::transaction(function () use ($request, $empleado): void {
            $datos = $request->validated();

            $empleado->persona()->update([
                'nombres' => $datos['nombres'],
                'apellidos' => $datos['apellidos'],
                'celular' => $datos['celular'],
                'correo' => $datos['correo'] ?? null,
                'habilidades' => $this->habilidadesDesdeRequest($datos),
            ]);

            $empleado->update([
                'fk_rol' => $datos['fk_rol'],
            ]);
        });

        return redirect()
            ->route('empleados.show', $empleado)
            ->with('success', 'Empleado actualizado correctamente.');
    }

    /**
     * Toggle the logical status of the employee without deleting records.
     */
    public function deshabilitar(Empleado $empleado): RedirectResponse
    {
        $empleado->update(['activo' => ! $empleado->activo]);

        $mensaje = $empleado->activo
            ? 'Empleado habilitado correctamente.'
            : 'Empleado deshabilitado correctamente. El registro se conserva.';

        return redirect()
            ->route('empleados.index')
            ->with('success', $mensaje);
    }

    /**
     * @return Collection<int, Rol>
     */
    private function roles(): Collection
    {
        return Rol::query()->orderBy('nombre_rol')->get();
    }

    /**
     * @param  array<string, mixed>  $datos
     * @return array{tecnicas: list<string>, blandas: list<string>}
     */
    private function habilidadesDesdeRequest(array $datos): array
    {
        return [
            'tecnicas' => $this->normalizarHabilidades($datos['habilidades_tecnicas'] ?? []),
            'blandas' => $this->normalizarHabilidades($datos['habilidades_blandas'] ?? []),
        ];
    }

    /**
     * Normalize a skill list coming from an array, JSON or comma separated string.
     *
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
}
