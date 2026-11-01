<?php

namespace Tests\Feature\Configuracion;

use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class UsuariosTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create(['name' => 'Diego Admin', 'email' => 'diego@empresa.pe']);
    }

    public function test_admin_sees_every_user_without_sensitive_data(): void
    {
        $reclutador = User::factory()->reclutador()->create(['name' => 'María Angela', 'email' => 'maria@empresa.pe']);
        $sinNombre = User::factory()->reclutador()->create(['name' => '', 'email' => 'anonimo@empresa.pe']);

        DB::table('sessions')->insert([
            'id' => 'sesion-maria', 'user_id' => $reclutador->id, 'ip_address' => '127.0.0.1',
            'user_agent' => 'test', 'payload' => '', 'last_activity' => now()->setDate(2026, 10, 30)->setTime(9, 15)->timestamp,
        ]);

        $html = $this->actingAs($this->admin)->get(route('configuracion.usuarios.index'))
            ->assertOk()
            ->assertSee('Usuarios y permisos')
            ->assertSee('Diego Admin')
            ->assertSee('(tú)')
            ->assertSee('María Angela')
            ->assertSee('maria@empresa.pe')
            ->assertSee('Desconocido')
            ->assertSee('Administrador')
            ->assertSee('Reclutador')
            ->assertSee('30/10/2026 09:15')
            ->assertSee('Permisos por rol')
            ->assertSee('data-menu-configuracion', false)
            ->getContent();

        foreach ([$this->admin, $reclutador, $sinNombre] as $usuario) {
            $this->assertStringNotContainsString($usuario->getAuthPassword(), $html);
        }

        $this->assertStringNotContainsString('remember_token', $html);
    }

    public function test_permission_matrix_reflects_the_real_authorization(): void
    {
        $matriz = User::matrizPermisos();

        $this->assertTrue($matriz['Firmar requerimientos y emitir actas']['admin']);
        $this->assertFalse($matriz['Firmar requerimientos y emitir actas']['reclutador']);
        $this->assertFalse($matriz['Contratar planes y descargar comprobantes']['reclutador']);
        $this->assertTrue($matriz['Operar el pipeline (CV, LinkedIn, contratar)']['reclutador']);
    }

    public function test_users_can_be_filtered_dynamically(): void
    {
        User::factory()->reclutador()->create(['name' => 'María Angela']);
        User::factory()->reclutador()->create(['name' => 'Pedro Bloqueado', 'activo' => false]);

        $this->actingAs($this->admin);

        $this->get(route('configuracion.usuarios.index', ['q' => 'maría']))
            ->assertSee('María Angela')->assertDontSee('Pedro Bloqueado')
            ->assertSee('x-data="filtrosDinamicos"', false);

        $this->get(route('configuracion.usuarios.index', ['rol' => 'admin']))
            ->assertSee('Diego Admin')->assertDontSee('María Angela');

        $this->get(route('configuracion.usuarios.index', ['estado' => 'inactivo']))
            ->assertSee('Pedro Bloqueado')->assertDontSee('María Angela');
    }

    public function test_admin_changes_roles_with_safeguards(): void
    {
        $reclutador = User::factory()->reclutador()->create(['name' => 'María Angela']);

        $this->actingAs($this->admin)
            ->patch(route('configuracion.usuarios.rol', $reclutador), ['rol' => 'admin'])
            ->assertSessionHas('success', 'Rol de María Angela actualizado a Administrador.');

        $this->assertTrue($reclutador->fresh()->esAdmin());
        $this->assertTrue($reclutador->fresh()->puedeFirmar());

        // Invalid role.
        $this->patch(route('configuracion.usuarios.rol', $reclutador), ['rol' => 'superusuario'])
            ->assertSessionHasErrors('rol');

    }

    public function test_admins_cannot_lock_themselves_out(): void
    {
        // Changing the own role or disabling the own account is rejected, so the
        // acting admin always remains an active admin.
        $this->actingAs($this->admin);

        $this->get(route('configuracion.usuarios.index'))->assertSee('Tu propia cuenta');

        $this->patch(route('configuracion.usuarios.rol', $this->admin), ['rol' => 'reclutador'])
            ->assertSessionHas('warning', 'No puedes cambiar tu propio rol.');
        $this->patch(route('configuracion.usuarios.estado', $this->admin))
            ->assertSessionHas('warning', 'No puedes deshabilitar tu propia cuenta.');

        $this->assertTrue($this->admin->fresh()->esAdmin());
        $this->assertTrue($this->admin->fresh()->estaActivo());

        // Another admin can be demoted and disabled while the acting admin remains.
        $otro = User::factory()->admin()->create();

        $this->patch(route('configuracion.usuarios.rol', $otro), ['rol' => 'reclutador'])->assertSessionHas('success');
        $this->patch(route('configuracion.usuarios.estado', $otro))->assertSessionHas('success');

        $this->assertFalse($otro->fresh()->esAdmin());
        $this->assertFalse($otro->fresh()->estaActivo());
    }

    public function test_disabled_users_cannot_sign_in_and_their_sessions_end(): void
    {
        $reclutador = User::factory()->reclutador()->create(['email' => 'maria@empresa.pe']);

        DB::table('sessions')->insert([
            'id' => 'sesion-abierta', 'user_id' => $reclutador->id, 'ip_address' => '127.0.0.1',
            'user_agent' => 'test', 'payload' => '', 'last_activity' => now()->timestamp,
        ]);

        $this->actingAs($this->admin)
            ->patch(route('configuracion.usuarios.estado', $reclutador))
            ->assertSessionHas('success', fn (string $m): bool => str_contains($m, 'deshabilitado'));

        $this->assertFalse($reclutador->fresh()->estaActivo());
        $this->assertDatabaseMissing('sessions', ['id' => 'sesion-abierta']);

        // A request of an already signed-in disabled user is logged out.
        $this->actingAs($reclutador->fresh())
            ->get(route('dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => LoginRequest::MENSAJE_CUENTA_DESHABILITADA]);
        $this->assertGuest();

        // Signing in is rejected.
        $this->post(route('login'), ['email' => 'maria@empresa.pe', 'password' => 'password'])
            ->assertSessionHasErrors(['email' => LoginRequest::MENSAJE_CUENTA_DESHABILITADA]);
        $this->assertGuest();

        // Enabled again: can sign in.
        $this->actingAs($this->admin)->patch(route('configuracion.usuarios.estado', $reclutador));
        auth()->logout();

        $this->post(route('login'), ['email' => 'maria@empresa.pe', 'password' => 'password']);
        $this->assertAuthenticatedAs($reclutador->fresh());
    }

    public function test_recruiters_cannot_manage_users(): void
    {
        $reclutador = User::factory()->reclutador()->create();

        $this->actingAs($reclutador)->get(route('configuracion.index'))
            ->assertOk()
            ->assertDontSee('Usuarios y permisos');

        $this->get(route('configuracion.usuarios.index'))->assertForbidden();
        $this->patch(route('configuracion.usuarios.rol', $this->admin), ['rol' => 'reclutador'])->assertForbidden();
        $this->patch(route('configuracion.usuarios.estado', $this->admin))->assertForbidden();

        $this->assertTrue($this->admin->fresh()->esAdmin());
        $this->assertTrue($this->admin->fresh()->estaActivo());
    }
}
