<?php

namespace Tests\Feature\Requerimiento;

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

class FirmaPasswordTest extends TestCase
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

        $requerimiento = Requerimiento::create([
            'titulo' => 'Desarrollador Backend',
            'fecha_limite' => null,
            'fk_empleado' => $empleado->id,
            'detalles' => ['habilidades_tecnicas' => [], 'habilidades_blandas' => []],
            'estado' => 'pendiente',
            'cantidad_vacantes' => 1,
            'fk_departamento' => $departamento->id,
            'fk_modalidad' => $modalidad->id,
        ]);

        return [$user, $requerimiento];
    }

    public function test_recruiters_cannot_sign_requirements(): void
    {
        [, $requerimiento] = $this->contexto();
        $reclutador = User::factory()->reclutador()->create();

        $this->actingAs($reclutador)->get(route('requerimientos.show', $requerimiento))
            ->assertOk()
            ->assertDontSee('Confirmación de firma digital');

        $this->actingAs($reclutador)
            ->post(route('requerimientos.aprobar', $requerimiento), ['password' => 'password'])
            ->assertForbidden();

        $this->assertSame('pendiente', $requerimiento->fresh()->estado);
        $this->assertDatabaseCount('firma_requerimiento', 0);
    }

    public function test_signature_modal_requires_the_current_password(): void
    {
        [$user, $requerimiento] = $this->contexto();

        $this->actingAs($user)->get(route('requerimientos.show', $requerimiento))
            ->assertOk()
            ->assertSee('Confirmación de firma digital')
            ->assertSee('Al firmar este requerimiento se generará el sello digital SHA-256 y no podrá volver a ser editado. Ingresa tu contraseña para autorizar la operación.')
            ->assertSee('name="password"', false)
            ->assertSee('placeholder="Ingresa tu contraseña actual"', false)
            ->assertSee('Confirmar y firmar')
            ->assertSee('Cancelar');

        $this->actingAs($user)->get(route('requerimientos.index'))
            ->assertOk()
            ->assertSee('Confirmación de firma digital')
            ->assertSee('name="password"', false);

        $this->actingAs($user)
            ->from(route('requerimientos.show', $requerimiento))
            ->post(route('requerimientos.aprobar', $requerimiento), [
                'requerimiento_id' => $requerimiento->id,
                'origen' => 'footer',
            ])
            ->assertRedirect(route('requerimientos.show', $requerimiento))
            ->assertSessionHasErrors('password');

        $this->assertSame('pendiente', $requerimiento->fresh()->estado);
        $this->assertSame(0, FirmaRequerimiento::count());
    }

    public function test_wrong_password_returns_a_validation_error(): void
    {
        [$user, $requerimiento] = $this->contexto();

        $this->actingAs($user)
            ->from(route('requerimientos.show', $requerimiento))
            ->post(route('requerimientos.aprobar', $requerimiento), [
                'password' => 'contraseña-incorrecta',
                'requerimiento_id' => $requerimiento->id,
                'origen' => 'footer',
            ])
            ->assertRedirect(route('requerimientos.show', $requerimiento))
            ->assertSessionHasErrors(['password' => 'Contraseña incorrecta']);

        $this->assertSame('pendiente', $requerimiento->fresh()->estado);
        $this->assertSame(0, FirmaRequerimiento::count());
    }

    public function test_wrong_password_is_rejected_and_the_error_is_visible_in_the_modal(): void
    {
        [$user, $requerimiento] = $this->contexto();

        $this->actingAs($user)
            ->from(route('requerimientos.show', $requerimiento))
            ->followingRedirects()
            ->post(route('requerimientos.aprobar', $requerimiento), [
                'password' => 'contraseña-incorrecta',
                'requerimiento_id' => $requerimiento->id,
                'origen' => 'footer',
            ])
            ->assertOk()
            ->assertSee('Contraseña incorrecta')
            ->assertSee('open: true', false);

        $this->assertSame('pendiente', $requerimiento->fresh()->estado);
        $this->assertSame(0, FirmaRequerimiento::count());
        Storage::disk('local')->assertMissing('requerimientos/requerimiento_'.$requerimiento->id.'.pdf');
    }

    public function test_correct_password_signs_and_seals_the_requirement(): void
    {
        [$user, $requerimiento] = $this->contexto();

        $this->actingAs($user)
            ->post(route('requerimientos.aprobar', $requerimiento), [
                'password' => 'password',
                'requerimiento_id' => $requerimiento->id,
                'origen' => 'footer',
            ])
            ->assertRedirect(route('requerimientos.show', $requerimiento))
            ->assertSessionHasNoErrors();

        $requerimiento->refresh();
        $firma = $requerimiento->firmas()->first();

        $this->assertSame('firmado', $requerimiento->estado);
        $this->assertSame(1, FirmaRequerimiento::count());
        $this->assertNotNull($firma);
        $this->assertSame(64, strlen($firma->hash));
        $this->assertSame('requerimientos/requerimiento_'.$requerimiento->id.'.pdf', $requerimiento->ruta_documento);
        Storage::disk('local')->assertExists($requerimiento->ruta_documento);
        $this->assertDatabaseHas('auditoria', [
            'accion' => 'requerimiento.firmado',
            'fk_user' => $user->id,
            'entidad' => 'Requerimiento',
            'entidad_id' => $requerimiento->id,
        ]);
    }
}
