<?php

namespace Tests\Feature\Requerimiento;

use App\Models\Departamento;
use App\Models\Empleado;
use App\Models\Modalidad;
use App\Models\Persona;
use App\Models\Requerimiento;
use App\Models\Rol;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReclutadorResponsableTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Departamento $departamento;

    private Modalidad $modalidad;

    private Empleado $reclutador;

    private Empleado $reclutadorInactivo;

    private Empleado $colaborador;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->admin()->create();
        $this->departamento = Departamento::create(['nombre_departamento' => 'Tecnología']);
        $this->modalidad = Modalidad::create(['nombre_modalidad' => 'Remoto']);

        Rol::forceCreate(['id' => 1, 'nombre_rol' => 'Administrador']);
        Rol::forceCreate(['id' => Rol::RECLUTADOR, 'nombre_rol' => 'Reclutador']);
        Rol::forceCreate(['id' => 3, 'nombre_rol' => 'Colaborador']);

        $this->reclutador = $this->crearEmpleado('Rosa', 'Reclutadora', Rol::RECLUTADOR);
        $this->reclutadorInactivo = $this->crearEmpleado('Raúl', 'Inactivo', Rol::RECLUTADOR, false);
        $this->colaborador = $this->crearEmpleado('Carlos', 'Colaborador', 3);
    }

    public function test_recruiter_selector_only_lists_active_recruiters(): void
    {
        $this->actingAs($this->user)->get(route('requerimientos.create'))
            ->assertOk()
            ->assertSee('Rosa Reclutadora')
            ->assertDontSee('Raúl Inactivo')
            ->assertDontSee('Carlos Colaborador');
    }

    public function test_requirement_cannot_be_assigned_to_a_non_recruiter_employee(): void
    {
        foreach ([$this->colaborador, $this->reclutadorInactivo] as $empleado) {
            $this->actingAs($this->user)
                ->post(route('requerimientos.store'), $this->payload($empleado))
                ->assertSessionHasErrors('fk_reclutador');
        }

        $this->assertDatabaseCount('requerimiento', 0);

        $this->actingAs($this->user)
            ->post(route('requerimientos.store'), $this->payload($this->reclutador))
            ->assertSessionHasNoErrors();

        $this->assertSame($this->reclutador->id, Requerimiento::query()->firstOrFail()->fk_empleado);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(Empleado $empleado): array
    {
        return [
            'titulo' => 'Analista de Datos',
            'cantidad_vacantes' => 1,
            'fecha_limite' => null,
            'fk_departamento' => $this->departamento->id,
            'fk_modalidad' => $this->modalidad->id,
            'fk_reclutador' => $empleado->id,
            'habilidades_tecnicas' => ['SQL'],
            'habilidades_blandas' => ['Comunicación'],
        ];
    }

    private function crearEmpleado(string $nombres, string $apellidos, int $rol, bool $activo = true): Empleado
    {
        $persona = Persona::create([
            'nombres' => $nombres,
            'apellidos' => $apellidos,
            'celular' => '999999999',
        ]);

        return Empleado::create([
            'fk_persona' => $persona->id,
            'fk_rol' => $rol,
            'activo' => $activo,
        ]);
    }
}
