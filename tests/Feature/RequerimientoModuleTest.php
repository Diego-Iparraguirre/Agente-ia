<?php

namespace Tests\Feature;

use App\Models\Departamento;
use App\Models\Empleado;
use App\Models\FirmaRequerimiento;
use App\Models\Modalidad;
use App\Models\Persona;
use App\Models\Requerimiento;
use App\Models\Rol;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RequerimientoModuleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');
    }

    private function contexto(): array
    {
        $user = User::factory()->admin()->create();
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

    public function test_crud_and_signature_flow(): void
    {
        [$user, $departamento, $modalidad, $empleado] = $this->contexto();

        $this->actingAs($user)->get(route('requerimientos.index'))->assertOk();
        $this->actingAs($user)->get(route('requerimientos.create'))->assertOk()->assertSee('Asistente de perfil');

        $payload = [
            'titulo' => 'Desarrollador Backend',
            'cantidad_vacantes' => 2,
            'fecha_limite' => '2026-12-31',
            'fk_departamento' => $departamento->id,
            'fk_modalidad' => $modalidad->id,
            'fk_reclutador' => $empleado->id,
            'habilidades_tecnicas' => 'Laravel, MySQL, Docker',
            'habilidades_blandas' => 'Trabajo en equipo, Comunicación',
        ];

        $response = $this->actingAs($user)->post(route('requerimientos.store'), $payload);
        $requerimiento = Requerimiento::firstOrFail();
        $response->assertRedirect(route('requerimientos.show', $requerimiento));

        $this->assertSame('pendiente', $requerimiento->estado);
        $this->assertSame(['Laravel', 'MySQL', 'Docker'], $requerimiento->detalles['habilidades_tecnicas']);
        $this->assertSame(['Trabajo en equipo', 'Comunicación'], $requerimiento->detalles['habilidades_blandas']);

        $this->actingAs($user)
            ->get(route('requerimientos.index'))
            ->assertOk()
            ->assertSee('Eliminar requerimiento')
            ->assertSee('Aprobar y firmar')
            ->assertDontSee('onsubmit="return confirm', false);

        $this->actingAs($user)->get(route('requerimientos.show', $requerimiento))->assertOk()->assertSee('Desarrollador Backend');
        $this->actingAs($user)->get(route('requerimientos.edit', $requerimiento))->assertOk();

        $this->actingAs($user)->put(route('requerimientos.update', $requerimiento), [
            ...$payload,
            'titulo' => 'Desarrollador Backend Senior',
        ])->assertRedirect(route('requerimientos.show', $requerimiento));

        $this->assertSame('Desarrollador Backend Senior', $requerimiento->fresh()->titulo);

        $this->actingAs($user)
            ->post(route('requerimientos.aprobar', $requerimiento), [
                'password' => 'password',
            ])
            ->assertRedirect(route('requerimientos.show', $requerimiento));

        $requerimiento->refresh();
        $firma = $requerimiento->firmas->first();

        $this->assertSame('firmado', $requerimiento->estado);
        $this->assertNotNull($firma?->hash);
        $this->assertSame(64, strlen($firma->hash));
        $this->assertNotNull($firma->fec_firma);
        $this->assertSame('requerimientos/requerimiento_'.$requerimiento->id.'.pdf', $requerimiento->ruta_documento);
        Storage::disk('local')->assertExists($requerimiento->ruta_documento);
        $this->assertSame(
            hash_file('sha256', Storage::disk('local')->path($requerimiento->ruta_documento)),
            $firma->hash_archivo
        );

        $this->actingAs($user)->get(route('requerimientos.pdf', $requerimiento))
            ->assertOk()
            ->assertDownload('requerimiento_'.$requerimiento->id.'.pdf');

        $this->actingAs($user)->get(route('requerimientos.edit', $requerimiento))->assertForbidden();
        $this->actingAs($user)->put(route('requerimientos.update', $requerimiento), $payload)->assertForbidden();
        $this->actingAs($user)->delete(route('requerimientos.destroy', $requerimiento))->assertForbidden();
        $this->actingAs($user)->post(route('requerimientos.aprobar', $requerimiento))->assertForbidden();

        $this->actingAs($user)->get(route('requerimientos.show', $requerimiento))
            ->assertOk()
            ->assertSee($firma->hash)
            ->assertSee('Descargar PDF');

        auth()->logout();

        $this->get(route('requerimientos.verificar', ['hash' => $firma->hash]))
            ->assertOk()
            ->assertSee('Documento Oficial Verificado')
            ->assertSee($requerimiento->titulo)
            ->assertSee($firma->hash)
            ->assertSee($firma->hash_archivo);

        $this->get(route('requerimientos.verificar', ['hash' => str_repeat('0', 64)]))
            ->assertOk()
            ->assertSee('Documento no auténtico o no registrado')
            ->assertSee(str_repeat('0', 64));
    }

    public function test_pdf_download_is_not_available_for_pending_or_missing_documents(): void
    {
        [$user, $departamento, $modalidad, $empleado] = $this->contexto();

        $requerimiento = Requerimiento::create([
            'titulo' => 'Pendiente de firma',
            'fecha_limite' => null,
            'fk_empleado' => $empleado->id,
            'detalles' => ['habilidades_tecnicas' => [], 'habilidades_blandas' => []],
            'estado' => 'pendiente',
            'cantidad_vacantes' => 1,
            'fk_departamento' => $departamento->id,
            'fk_modalidad' => $modalidad->id,
        ]);

        $this->actingAs($user)
            ->get(route('requerimientos.pdf', $requerimiento))
            ->assertNotFound();

        $requerimiento->update(['estado' => 'firmado']);

        $this->actingAs($user)
            ->get(route('requerimientos.pdf', $requerimiento))
            ->assertNotFound();

        auth()->logout();

        $this->get(route('requerimientos.pdf', $requerimiento))
            ->assertRedirect(route('login'));
    }

    public function test_pending_requirement_can_be_deleted(): void
    {
        [$user, $departamento, $modalidad, $empleado] = $this->contexto();
        $requerimiento = Requerimiento::create([
            'titulo' => 'Temporal',
            'fecha_limite' => null,
            'fk_empleado' => $empleado->id,
            'detalles' => ['habilidades_tecnicas' => [], 'habilidades_blandas' => []],
            'estado' => 'pendiente',
            'cantidad_vacantes' => 1,
            'fk_departamento' => $departamento->id,
            'fk_modalidad' => $modalidad->id,
        ]);

        $this->actingAs($user)
            ->delete(route('requerimientos.destroy', $requerimiento))
            ->assertRedirect(route('requerimientos.index'));

        $this->assertDatabaseMissing('requerimiento', ['id' => $requerimiento->id]);
        $this->assertSame(0, FirmaRequerimiento::count());
    }

    public function test_recruiters_cannot_delete_requirements(): void
    {
        [, $departamento, $modalidad, $empleado] = $this->contexto();
        $reclutador = User::factory()->reclutador()->create();

        $requerimiento = Requerimiento::create([
            'titulo' => 'Temporal',
            'fecha_limite' => null,
            'fk_empleado' => $empleado->id,
            'detalles' => ['habilidades_tecnicas' => [], 'habilidades_blandas' => []],
            'estado' => 'pendiente',
            'cantidad_vacantes' => 1,
            'fk_departamento' => $departamento->id,
            'fk_modalidad' => $modalidad->id,
        ]);

        $this->actingAs($reclutador)->get(route('requerimientos.index'))
            ->assertOk()
            ->assertDontSee('Eliminar requerimiento');

        $this->actingAs($reclutador)
            ->delete(route('requerimientos.destroy', $requerimiento))
            ->assertForbidden();

        $this->assertDatabaseHas('requerimiento', ['id' => $requerimiento->id]);
    }
}
