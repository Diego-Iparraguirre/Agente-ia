<?php

namespace Tests\Feature;

use App\Models\SolicitudContacto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PanelContactoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'app.sitio_venta' => true,
            'services.ventas.administradores' => ['dt@dinamite.test'],
        ]);
    }

    public function test_dt_user_can_see_contact_inbox(): void
    {
        $dt = User::factory()->admin()->create(['email' => 'dt@dinamite.test']);
        SolicitudContacto::create($this->datosSolicitud());

        $this->actingAs($dt)
            ->get(route('panel.contacto.index'))
            ->assertOk()
            ->assertSee('Comercial Andina');
    }

    public function test_guest_is_redirected_to_panel_login(): void
    {
        $this->get(route('panel.contacto.index'))->assertRedirect(route('panel.login'));
    }

    public function test_regular_user_cannot_access_contact_inbox(): void
    {
        $empresa = User::factory()->admin()->create(['email' => 'admin@empresa.pe']);

        $this->actingAs($empresa)
            ->get(route('panel.contacto.index'))
            ->assertForbidden();
    }

    public function test_dt_user_can_mark_contact_solicitud_as_attended(): void
    {
        $dt = User::factory()->admin()->create(['email' => 'dt@dinamite.test']);
        $solicitud = SolicitudContacto::create($this->datosSolicitud());

        $this->actingAs($dt)
            ->patch(route('panel.contacto.atendido', $solicitud))
            ->assertSessionHas('success');

        $this->assertTrue($solicitud->fresh()->atendido);
        $this->assertNotNull($solicitud->fresh()->atendido_at);
        $this->assertDatabaseHas('auditoria', ['accion' => 'contacto.atendido', 'fk_user' => $dt->id]);
    }

    public function test_already_attended_solicitud_returns_warning(): void
    {
        $dt = User::factory()->admin()->create(['email' => 'dt@dinamite.test']);
        $solicitud = SolicitudContacto::create($this->datosSolicitud());
        $solicitud->marcarAtendido();

        $this->actingAs($dt)
            ->patch(route('panel.contacto.atendido', $solicitud))
            ->assertSessionHas('warning');
    }

    /**
     * @return array<string, mixed>
     */
    private function datosSolicitud(): array
    {
        return [
            'nombres' => 'Ana Pérez',
            'empresa' => 'Comercial Andina',
            'correo' => 'ana@andina.pe',
            'mensaje' => 'Queremos ordenar nuestros procesos de selección.',
        ];
    }
}
