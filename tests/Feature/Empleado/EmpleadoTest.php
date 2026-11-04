<?php

namespace Tests\Feature\Empleado;

use App\Models\CandidatoExterno;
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
    public function test_index_can_be_searched_by_names_and_surnames(): void
    {
        $rol = Rol::create(['nombre_rol' => 'Analista']);
        $this->crearEmpleado($rol, ['nombres' => 'Ana María', 'apellidos' => 'Pérez Soto']);
        $this->crearEmpleado($rol, ['nombres' => 'Luis', 'apellidos' => 'Gómez Pérez']);
        $this->crearEmpleado($rol, ['nombres' => 'Carla', 'apellidos' => 'Ríos']);

        $this->get(route('empleados.index', ['q' => 'pérez']))
            ->assertOk()
            ->assertSee('Ana María Pérez Soto')
            ->assertSee('Luis Gómez Pérez')
            ->assertDontSee('Carla Ríos')
            ->assertSee('x-data="filtrosDinamicos"', false)
            ->assertSee('data-dinamico="resultados"', false)
            ->assertDontSee('>Buscar</button>', false);

        $this->get(route('empleados.index', ['q' => 'ana soto']))
            ->assertSee('Ana María Pérez Soto')
            ->assertDontSee('Luis Gómez Pérez');
    }

    public function test_incomplete_employees_are_counted_flagged_and_filterable(): void
    {
        $rol = Rol::create(['nombre_rol' => 'Colaborador']);
        $completo = $this->crearEmpleado($rol, ['nombres' => 'Ana', 'apellidos' => 'Completa']);
        $sinContacto = $this->crearEmpleado($rol, ['nombres' => 'Avelino', 'apellidos' => 'Linkedin', 'celular' => null, 'correo' => null, 'habilidades' => null]);
        $this->crearEmpleado($rol, ['nombres' => 'Carlos', 'apellidos' => 'Prefijo', 'celular' => '+51987654321']);
        $this->crearEmpleado($rol, ['nombres' => 'Inés', 'apellidos' => 'Inactiva', 'correo' => null], ['activo' => false]);

        // Hired from LinkedIn.
        CandidatoExterno::create(['nombres' => 'Avelino', 'fk_persona_contratada' => $sinContacto->fk_persona, 'contratado_at' => now()]);

        $html = $this->get(route('empleados.index'))
            ->assertOk()
            ->assertSee('2 empleados tienen datos incompletos.')
            ->assertSee('Ver incompletos')
            ->assertSee('Contratado desde CV/LinkedIn')
            ->assertSee('Faltan: Celular (9 dígitos), Correo, Habilidades técnicas, Habilidades blandas', false)
            ->assertSee('Completar')
            ->getContent();

        $this->assertSame(2, substr_count($html, 'data-empleado-incompleto'));

        $this->get(route('empleados.index', ['incompletos' => 1]))
            ->assertSee('Avelino Linkedin')
            ->assertSee('Carlos Prefijo')
            ->assertDontSee('Ana Completa')
            ->assertSee('Ver todos');

        $this->get(route('empleados.show', $sinContacto))
            ->assertSee('Registro incompleto.')
            ->assertSee('Completar datos');

        $this->get(route('empleados.show', $completo))
            ->assertDontSee('Registro incompleto.');
    }

    public function test_phone_with_country_code_is_saved_as_nine_digits_without_truncation(): void
    {
        $rol = Rol::create(['nombre_rol' => 'Colaborador']);
        $empleado = $this->crearEmpleado($rol, ['celular' => '+51987654321']);

        // The edit form shows the normalized number instead of a truncated one.
        $this->get(route('empleados.edit', $empleado))
            ->assertOk()
            ->assertSee('value="987654321"', false)
            ->assertDontSee('value="519876543"', false);

        $this->put(route('empleados.update', $empleado), [
            'nombres' => 'Ana', 'apellidos' => 'Pérez', 'celular' => '+51 912 345 678', 'correo' => 'ana@gmail.com',
            'fk_rol' => $rol->id, 'habilidades_tecnicas' => '["PHP"]', 'habilidades_blandas' => '["Liderazgo"]',
        ])->assertSessionHasNoErrors();

        $this->assertSame('912345678', $empleado->fresh()->persona->celular);

        // A number that is still invalid after normalization is rejected, not cut.
        $this->put(route('empleados.update', $empleado), [
            'nombres' => 'Ana', 'apellidos' => 'Pérez', 'celular' => '+51 912 345', 'correo' => 'ana@gmail.com',
            'fk_rol' => $rol->id, 'habilidades_tecnicas' => '["PHP"]', 'habilidades_blandas' => '["Liderazgo"]',
        ])->assertSessionHasErrors(['celular' => 'El celular debe tener 9 dígitos (se acepta con +51).']);

        $this->assertSame('912345678', $empleado->fresh()->persona->celular);
    }

    public function test_email_message_explains_the_domain_requirement(): void
    {
        $rol = Rol::create(['nombre_rol' => 'Colaborador']);
        $empleado = $this->crearEmpleado($rol);

        $this->put(route('empleados.update', $empleado), [
            'nombres' => 'Ana', 'apellidos' => 'Pérez', 'celular' => '987654321', 'correo' => 'correo-sin-arroba',
            'fk_rol' => $rol->id, 'habilidades_tecnicas' => '["PHP"]', 'habilidades_blandas' => '["Liderazgo"]',
        ])->assertSessionHasErrors(['correo' => 'Ingresa un correo válido cuyo dominio reciba correos (por ejemplo @gmail.com o el de tu empresa). Los dominios de ejemplo como @example.com no se aceptan.']);
    }

    public function test_all_employee_fields_are_mandatory(): void
    {
        $rol = Rol::create(['nombre_rol' => 'Colaborador']);
        $empleado = $this->crearEmpleado($rol, ['correo' => null, 'habilidades' => null]);

        $this->put(route('empleados.update', $empleado), [
            'nombres' => 'desconocido',
            'apellidos' => 'Pérez',
            'celular' => '987654321',
            'correo' => '',
            'fk_rol' => $rol->id,
            'habilidades_tecnicas' => '[]',
            'habilidades_blandas' => '[]',
        ])->assertSessionHasErrors([
            'nombres' => 'Ingresa los nombres reales del empleado.',
            'correo' => 'El correo es obligatorio.',
            'habilidades_tecnicas' => 'Registra al menos una habilidad técnica.',
            'habilidades_blandas' => 'Registra al menos una habilidad blanda.',
        ]);

        $this->put(route('empleados.update', $empleado), [
            'nombres' => 'Ana',
            'apellidos' => 'Pérez',
            'celular' => '987654321',
            'correo' => 'ana@gmail.com',
            'fk_rol' => $rol->id,
            'habilidades_tecnicas' => '["PHP"]',
            'habilidades_blandas' => '["Liderazgo"]',
        ])->assertSessionHasNoErrors();

        $this->assertTrue($empleado->fresh()->persona->estaCompleta());
    }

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
