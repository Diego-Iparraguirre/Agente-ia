<?php

namespace Tests\Feature\Configuracion;

use App\Http\Controllers\Configuracion\SeguridadController;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SeguridadTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        config(['session.lifetime' => 120]);
        $this->admin = User::factory()->admin()->create(['name' => 'Diego Admin']);
        $this->actingAs($this->admin);
    }

    public function test_active_sessions_are_listed_and_can_be_closed(): void
    {
        $maria = User::factory()->reclutador()->create(['name' => 'María Angela']);
        $this->sesion('sesion-maria', $maria, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/120.0 Safari/537.36', now()->subMinutes(5));
        $this->sesion('sesion-vieja', $maria, 'Mozilla/5.0 (X11; Linux x86_64) Firefox/120.0', now()->subHours(5));

        $this->get(route('configuracion.seguridad.index'))
            ->assertOk()
            ->assertSee('María Angela')
            ->assertSee('Chrome en Windows')
            ->assertDontSee('Firefox en Linux')
            ->assertSee('Cerrar todas las demás');

        $this->delete(route('configuracion.seguridad.sesiones.cerrar', 'sesion-maria'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('sessions', ['id' => 'sesion-maria']);
        $this->assertDatabaseHas('auditoria', ['accion' => 'acceso.sesion_cerrada', 'entidad_id' => $maria->id]);

        $this->delete(route('configuracion.seguridad.sesiones.cerrar', 'no-existe'))
            ->assertSessionHas('warning', 'La sesión ya no existe.');
    }

    public function test_all_other_sessions_can_be_closed(): void
    {
        $this->sesion('a', User::factory()->create(), 'Chrome/1', now());
        $this->sesion('b', User::factory()->create(), 'Chrome/1', now());

        $this->post(route('configuracion.seguridad.sesiones.cerrar-otras'))
            ->assertSessionHas('success', '2 sesión(es) cerrada(s). Solo queda abierta la tuya.');

        $this->assertSame(0, DB::table('sessions')->count());
    }

    public function test_session_lifetime_is_configurable(): void
    {
        $this->put(route('configuracion.seguridad.duracion'), ['duracion' => 5])
            ->assertSessionHasErrors(['duracion' => 'La duración mínima es de 15 minutos.']);

        $this->put(route('configuracion.seguridad.duracion'), ['duracion' => 45])
            ->assertSessionHas('success', 'Las sesiones inactivas se cerrarán después de 45 minutos.');

        $this->assertSame(45, config('session.lifetime'));
        $this->assertDatabaseHas('ajuste', ['clave' => 'sesion.duracion_minutos', 'valor' => '45']);
        $this->get(route('configuracion.seguridad.index'))->assertSee('Configurado aquí');
    }

    public function test_devices_are_described_from_the_user_agent(): void
    {
        $this->assertSame('Edge en Windows', SeguridadController::describirDispositivo('Mozilla/5.0 (Windows NT 10.0) Chrome/120 Edg/120'));
        $this->assertSame('Safari en iOS', SeguridadController::describirDispositivo('Mozilla/5.0 (iPhone; CPU iPhone OS 17_0) Safari/604.1'));
        $this->assertSame('Chrome en Android', SeguridadController::describirDispositivo('Mozilla/5.0 (Linux; Android 14) Chrome/120 Mobile Safari/537.36'));
        $this->assertSame('Dispositivo desconocido', SeguridadController::describirDispositivo(null));
    }

    public function test_recruiters_cannot_manage_security(): void
    {
        $this->actingAs(User::factory()->reclutador()->create());

        $this->get(route('configuracion.seguridad.index'))->assertForbidden();
        $this->post(route('configuracion.seguridad.sesiones.cerrar-otras'))->assertForbidden();
    }

    private function sesion(string $id, User $usuario, string $agente, $actividad): void
    {
        DB::table('sessions')->insert([
            'id' => $id, 'user_id' => $usuario->id, 'ip_address' => '10.0.0.5',
            'user_agent' => $agente, 'payload' => '', 'last_activity' => $actividad->timestamp,
        ]);
    }
}
