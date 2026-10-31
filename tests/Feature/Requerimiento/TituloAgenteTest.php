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

class TituloAgenteTest extends TestCase
{
    use RefreshDatabase;

    private function contexto(): array
    {
        $user = User::factory()->create();
        $rol = Rol::forceCreate(['id' => Rol::RECLUTADOR, 'nombre_rol' => 'Reclutador']);
        $departamento = Departamento::create(['nombre_departamento' => 'Tecnología']);
        $modalidad = Modalidad::create(['nombre_modalidad' => 'Remoto']);
        $persona = Persona::create([
            'nombres' => 'Ana',
            'apellidos' => 'Pérez',
            'celular' => '999999999',
        ]);
        $empleado = Empleado::create([
            'fk_persona' => $persona->id,
            'fk_rol' => $rol->id,
            'activo' => true,
        ]);

        return [$user, $departamento, $modalidad, $empleado];
    }

    public function test_create_page_binds_the_agent_title_suggestion_to_the_form(): void
    {
        [$user] = $this->contexto();

        $this->actingAs($user)->get(route('requerimientos.create'))
            ->assertOk()
            ->assertSee('x-model="titulo"', false)
            ->assertSee('maxlength="60"', false)
            ->assertSee('tituloSugerido', false)
            ->assertSee('Usar sugerencia');
    }

    public function test_titulo_is_normalized_and_limited_for_agent_suggestions(): void
    {
        [$user, $departamento, $modalidad, $empleado] = $this->contexto();

        $payload = [
            'cantidad_vacantes' => 1,
            'fecha_limite' => null,
            'fk_departamento' => $departamento->id,
            'fk_modalidad' => $modalidad->id,
            'fk_reclutador' => $empleado->id,
            'habilidades_tecnicas' => '',
            'habilidades_blandas' => '',
        ];

        $this->actingAs($user)->post(route('requerimientos.store'), [
            ...$payload,
            'titulo' => '  Desarrollador   Backend  ',
        ])->assertRedirect();

        $this->assertSame('Desarrollador Backend', Requerimiento::firstOrFail()->titulo);

        $this->actingAs($user)->post(route('requerimientos.store'), [
            ...$payload,
            'titulo' => str_repeat('a', 61),
        ])->assertSessionHasErrors('titulo');

        $this->assertSame(1, Requerimiento::count());
    }
}
