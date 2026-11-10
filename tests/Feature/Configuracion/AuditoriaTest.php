<?php

namespace Tests\Feature\Configuracion;

use App\Models\Auditoria;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditoriaTest extends TestCase
{
    use RefreshDatabase;

    public function test_sign_in_sign_out_and_failed_attempts_are_audited(): void
    {
        $usuario = User::factory()->reclutador()->create(['email' => 'maria@empresa.pe']);

        $this->post(route('login'), ['email' => 'maria@empresa.pe', 'password' => 'incorrecta']);
        $this->post(route('login'), ['email' => 'maria@empresa.pe', 'password' => 'password']);
        $this->post(route('logout'));

        $this->assertSame(
            ['acceso.fallido', 'acceso.inicio', 'acceso.cierre'],
            Auditoria::query()->orderBy('id')->pluck('accion')->all()
        );

        $fallido = Auditoria::query()->where('accion', 'acceso.fallido')->sole();
        $this->assertStringContainsString('maria@empresa.pe', $fallido->descripcion);
        $this->assertSame($usuario->id, Auditoria::query()->where('accion', 'acceso.inicio')->sole()->fk_user);
        $this->assertSame('127.0.0.1', $fallido->ip);
    }

    public function test_key_actions_are_audited(): void
    {
        $admin = User::factory()->admin()->create();
        $reclutador = User::factory()->reclutador()->create(['name' => 'María Angela']);

        $this->actingAs($admin)->patch(route('configuracion.usuarios.rol', $reclutador), ['rol' => 'admin']);
        $this->actingAs($admin)->patch(route('configuracion.usuarios.estado', $reclutador));
        $this->actingAs($admin)->put(route('configuracion.empresa.update'), [
            'tipo_documento' => 'RUC', 'numero_documento' => '20512345678', 'razon_social' => 'Cliente S.A.C.',
            'direccion' => 'Av. Luzuriaga 123', 'correo' => 'facturacion@cliente.pe',
        ]);

        $this->assertDatabaseHas('auditoria', ['accion' => 'usuario.rol', 'fk_user' => $admin->id, 'descripcion' => 'Cambió el rol de María Angela a Administrador', 'entidad' => 'User', 'entidad_id' => $reclutador->id]);
        $this->assertDatabaseHas('auditoria', ['accion' => 'usuario.deshabilitado', 'descripcion' => 'Deshabilitó el acceso de María Angela']);
        $this->assertDatabaseHas('auditoria', ['accion' => 'configuracion.empresa', 'descripcion' => 'Actualizó los datos de la empresa (RUC 20512345678)']);
    }

    public function test_admin_browses_and_filters_the_log(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Diego Admin']);
        $this->actingAs($admin);

        auditar('requerimiento.firmado', 'Firmó digitalmente el requerimiento «Desarrollador Backend»');
        auditar('plan.pago', 'Pagó S/ 49.90 por Superior Mensual (Yape)');
        $antiguo = auditar('acceso.inicio', 'Inició sesión');
        Auditoria::query()->whereKey($antiguo->id)->update(['created_at' => '2026-01-15 10:00:00']);

        $this->get(route('configuracion.auditoria.index'))
            ->assertOk()
            ->assertSee('Firmó digitalmente el requerimiento «Desarrollador Backend»')
            ->assertSee('Diego Admin')
            ->assertSee('Requerimientos')
            ->assertSee('x-data="filtrosDinamicos"', false)
            ->assertSee('data-menu-configuracion', false);

        $this->get(route('configuracion.auditoria.index', ['categoria' => 'plan']))
            ->assertSee('Pagó S/ 49.90')->assertDontSee('Desarrollador Backend');

        $this->get(route('configuracion.auditoria.index', ['q' => 'backend']))
            ->assertSee('Desarrollador Backend')->assertDontSee('Pagó S/ 49.90');

        $this->get(route('configuracion.auditoria.index', ['hasta' => '2026-01-31']))
            ->assertSee('Inició sesión')->assertDontSee('Desarrollador Backend');
    }

    public function test_recruiters_cannot_see_the_audit_log(): void
    {
        $this->actingAs(User::factory()->reclutador()->create())
            ->get(route('configuracion.auditoria.index'))
            ->assertForbidden();
    }
}
