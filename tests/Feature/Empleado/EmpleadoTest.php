<?php

namespace Tests\Feature\Empleado;

use App\Models\Empleado;
use App\Models\Persona;
use App\Models\Rol;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmpleadoTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    }

    public function test_index_lists_employees_and_applies_cumulative_filters(): void
    {
        $rolReclutador = $this->crearRol('Reclutador');
        $rolAnalista = $this->crearRol('Analista');

        $this->crearEmpleado($rolReclutador, [
            'nombres' => 'Ana',
            'apellidos' => 'Pérez',
        ]);

        $this->crearEmpleado($rolAnalista, [
            'nombres' => 'Luis',
            'apellidos' => 'Gómez',
        ], [
            'activo' => false,
        ]);

        // The directory opens on active employees.
        $this->get(route('empleados.index'))
            ->assertOk()
            ->assertSee('Ana Pérez')
            ->assertDontSee('Luis Gómez')
            ->assertDontSee('Limpiar filtros');

        $this->get(route('empleados.index', ['estado' => 'todos']))
            ->assertOk()
            ->assertSee('Ana Pérez')
            ->assertSee('Luis Gómez')
            ->assertSee('Reclutador')
            ->assertSee('Analista')
            ->assertSee('Limpiar filtros');

        $this->get(route('empleados.index', ['estado' => 'activo']))
            ->assertOk()
            ->assertSee('Ana Pérez')
            ->assertDontSee('Luis Gómez');

        $this->get(route('empleados.index', ['estado' => 'inactivo']))
            ->assertOk()
            ->assertSee('Luis Gómez')
            ->assertDontSee('Ana Pérez');

        $this->get(route('empleados.index', ['rol' => $rolReclutador->id]))
            ->assertOk()
            ->assertSee('Ana Pérez')
            ->assertDontSee('Luis Gómez');

        $this->get(route('empleados.index', [
            'estado' => 'activo',
            'rol' => $rolAnalista->id,
        ]))
            ->assertOk()
            ->assertDontSee('Ana Pérez')
            ->assertDontSee('Luis Gómez');
    }

    public function test_create_and_edit_views_load_roles_and_existing_data(): void
    {
        $rol = $this->crearRol('Reclutador');
        $empleado = $this->crearEmpleado($rol);

        $this->get(route('empleados.create'))
            ->assertOk()
            ->assertSee('Nuevo empleado')
            ->assertSee('Reclutador')
            ->assertSee('Paso 1');

        $this->get(route('empleados.edit', $empleado))
            ->assertOk()
            ->assertSee('Editar empleado')
            ->assertSee('Ana')
            ->assertSee('Pérez')
            ->assertSee('PHP')
            ->assertSee('Liderazgo')
            ->assertSee('Reclutador');
    }

    public function test_store_creates_persona_and_empleado_with_skills_json(): void
    {
        $rol = $this->crearRol('Reclutador');

        $response = $this->post(route('empleados.store'), [
            'nombres' => 'Ana',
            'apellidos' => 'Pérez',
            'celular' => '987654321',
            'correo' => 'ana@gmail.com',
            'fk_rol' => $rol->id,
            'habilidades_tecnicas' => json_encode(['PHP', 'Laravel']),
            'habilidades_blandas' => json_encode(['Liderazgo', 'Comunicación asertiva']),
        ]);

        $empleado = Empleado::query()->with('persona')->firstOrFail();

        $response->assertRedirect(route('empleados.show', $empleado));
        $response->assertSessionHas('success');

        $this->assertSame('Ana', $empleado->persona->nombres);
        $this->assertSame('Pérez', $empleado->persona->apellidos);
        $this->assertSame('987654321', $empleado->persona->celular);
        $this->assertSame('ana@gmail.com', $empleado->persona->correo);
        $this->assertSame($rol->id, $empleado->fk_rol);
        $this->assertTrue($empleado->activo);
        $this->assertSame(now()->toDateString(), $empleado->fec_incorporacion->toDateString());
        $this->assertSame([
            'tecnicas' => ['PHP', 'Laravel'],
            'blandas' => ['Liderazgo', 'Comunicación asertiva'],
        ], $empleado->persona->habilidades);

        $this->assertDatabaseHas('persona', [
            'nombres' => 'Ana',
            'apellidos' => 'Pérez',
            'celular' => '987654321',
        ]);
    }

    public function test_update_syncs_persona_and_empleado_records(): void
    {
        $rol = $this->crearRol('Reclutador');
        $nuevoRol = $this->crearRol('Analista');
        $empleado = $this->crearEmpleado($rol);

        $response = $this->put(route('empleados.update', $empleado), [
            'nombres' => 'Ana María',
            'apellidos' => 'Pérez López',
            'celular' => '912345678',
            'correo' => 'ana.perez@gmail.com',
            'fk_rol' => $nuevoRol->id,
            'habilidades_tecnicas' => ['PHP', 'MySQL'],
            'habilidades_blandas' => ['Empatía'],
        ]);

        $response->assertRedirect(route('empleados.show', $empleado));
        $response->assertSessionHas('success');

        $empleado->refresh()->load('persona');

        $this->assertSame('Ana María', $empleado->persona->nombres);
        $this->assertSame('Pérez López', $empleado->persona->apellidos);
        $this->assertSame('912345678', $empleado->persona->celular);
        $this->assertSame('ana.perez@gmail.com', $empleado->persona->correo);
        $this->assertSame($nuevoRol->id, $empleado->fk_rol);
        $this->assertSame([
            'tecnicas' => ['PHP', 'MySQL'],
            'blandas' => ['Empatía'],
        ], $empleado->persona->habilidades);
    }

    public function test_celular_must_have_exactly_nine_digits(): void
    {
        $rol = $this->crearRol('Reclutador');

        $payload = [
            'nombres' => 'Ana',
            'apellidos' => 'Pérez',
            'celular' => '12345678',
            'correo' => 'ana@gmail.com',
            'fk_rol' => $rol->id,
        ];

        $this->post(route('empleados.store'), $payload)
            ->assertSessionHasErrors('celular');

        $this->post(route('empleados.store'), array_merge($payload, ['celular' => '1234567890']))
            ->assertSessionHasErrors('celular');

        $this->post(route('empleados.store'), array_merge($payload, ['celular' => '12345678a']))
            ->assertSessionHasErrors('celular');

        $this->assertDatabaseCount('persona', 0);
        $this->assertDatabaseCount('empleado', 0);
    }

    public function test_store_validates_email_and_existing_role(): void
    {
        $rol = $this->crearRol('Reclutador');

        $payload = [
            'nombres' => 'Ana',
            'apellidos' => 'Pérez',
            'celular' => '987654321',
            'correo' => 'correo-invalido',
            'fk_rol' => $rol->id,
        ];

        $this->post(route('empleados.store'), $payload)
            ->assertSessionHasErrors('correo');

        $this->post(route('empleados.store'), array_merge($payload, [
            'correo' => 'ana@gmail.com',
            'fk_rol' => 999999,
        ]))
            ->assertSessionHasErrors('fk_rol');

        $this->assertDatabaseCount('empleado', 0);
    }

    public function test_deshabilitar_toggles_active_without_deleting_records(): void
    {
        $rol = $this->crearRol('Reclutador');
        $empleado = $this->crearEmpleado($rol);

        $this->patch(route('empleados.deshabilitar', $empleado))
            ->assertRedirect(route('empleados.index'))
            ->assertSessionHas('success');

        $this->assertFalse($empleado->refresh()->activo);
        $this->assertDatabaseHas('empleado', ['id' => $empleado->id]);
        $this->assertDatabaseHas('persona', ['id' => $empleado->fk_persona]);

        $this->patch(route('empleados.deshabilitar', $empleado))
            ->assertRedirect(route('empleados.index'))
            ->assertSessionHas('success');

        $this->assertTrue($empleado->refresh()->activo);
        $this->assertDatabaseCount('empleado', 1);
        $this->assertDatabaseCount('persona', 1);
    }

    public function test_show_displays_the_institutional_profile_without_database_ids(): void
    {
        $rol = $this->crearRol('Reclutador');
        $empleado = $this->crearEmpleado($rol);

        $this->get(route('empleados.show', $empleado))
            ->assertOk()
            ->assertSee('Ana Pérez')
            ->assertSee('987654321')
            ->assertSee('ana@gmail.com')
            ->assertSee('Reclutador')
            ->assertSee('PHP')
            ->assertSee('Liderazgo')
            ->assertDontSee('fk_persona')
            ->assertDontSee('fk_rol');
    }

    public function test_profile_hides_management_actions_and_returns_to_the_requirement_when_coming_from_postulaciones(): void
    {
        $rol = $this->crearRol('Reclutador');
        $empleado = $this->crearEmpleado($rol, [
            'habilidades' => [
                'tecnicas' => ['PHP', 'Laravel'],
                'blandas' => ['Comunicación', 'Liderazgo'],
            ],
        ]);

        $this->get(route('empleados.show', [
            'empleado' => $empleado,
            'from' => 'postulaciones',
            'requerimiento' => 15,
        ]))
            ->assertOk()
            ->assertSee('PHP')
            ->assertSee('Laravel')
            ->assertSee('Comunicación')
            ->assertSee('Liderazgo')
            ->assertSee(route('postulaciones.show', 15), false)
            ->assertDontSee('Editar empleado')
            ->assertDontSee('Deshabilitar');
    }

    public function test_person_profile_displays_all_skills_for_a_candidate_without_an_employee_record(): void
    {
        $persona = Persona::create([
            'nombres' => 'Carla',
            'apellidos' => 'Candidata',
            'celular' => '911111111',
            'correo' => 'carla@example.com',
            'habilidades' => [
                'tecnicas' => ['PHP', 'Laravel', 'MySQL'],
                'blandas' => ['Comunicación', 'Trabajo en equipo', 'Liderazgo'],
            ],
        ]);

        $this->get(route('empleados.persona.show', [
            'persona' => $persona,
            'from' => 'postulaciones',
            'requerimiento' => 22,
        ]))
            ->assertOk()
            ->assertSee('Carla Candidata')
            ->assertSee('Candidato en proceso de selección')
            ->assertSee('PHP')
            ->assertSee('Laravel')
            ->assertSee('MySQL')
            ->assertSee('Comunicación')
            ->assertSee('Trabajo en equipo')
            ->assertSee('Liderazgo')
            ->assertSee(route('postulaciones.show', 22), false)
            ->assertSee(route('postulaciones.index'), false)
            ->assertDontSee('Editar empleado')
            ->assertDontSee('Deshabilitar');
    }

    public function test_person_profile_falls_back_to_the_postulaciones_directory_without_a_requirement(): void
    {
        $persona = Persona::create([
            'nombres' => 'Diego',
            'apellidos' => 'Externo',
            'habilidades' => ['tecnicas' => ['PHP'], 'blandas' => []],
        ]);

        $this->get(route('empleados.persona.show', [
            'persona' => $persona,
            'from' => 'postulaciones',
        ]))
            ->assertOk()
            ->assertSee(route('postulaciones.index'), false)
            ->assertDontSee('Editar empleado')
            ->assertDontSee('Deshabilitar');
    }

    private function crearRol(string $nombre): Rol
    {
        return Rol::create(['nombre_rol' => $nombre]);
    }

    /**
     * @param  array<string, mixed>  $personaAtributos
     * @param  array<string, mixed>  $empleadoAtributos
     */
    private function crearEmpleado(Rol $rol, array $personaAtributos = [], array $empleadoAtributos = []): Empleado
    {
        $persona = Persona::create(array_merge([
            'nombres' => 'Ana',
            'apellidos' => 'Pérez',
            'celular' => '987654321',
            'correo' => 'ana@gmail.com',
            'habilidades' => [
                'tecnicas' => ['PHP'],
                'blandas' => ['Liderazgo'],
            ],
        ], $personaAtributos));

        return Empleado::create(array_merge([
            'fk_persona' => $persona->id,
            'fk_rol' => $rol->id,
            'fec_incorporacion' => now()->toDateString(),
            'activo' => true,
        ], $empleadoAtributos));
    }
}
