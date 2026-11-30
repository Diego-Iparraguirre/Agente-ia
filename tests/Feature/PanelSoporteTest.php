<?php

namespace Tests\Feature;

use App\Models\SolicitudSoporte;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PanelSoporteTest extends TestCase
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

    public function test_dt_user_can_see_soporte_inbox(): void
    {
        $dt = User::factory()->admin()->create(['email' => 'dt@dinamite.test']);
        $empresa = User::factory()->admin()->create();
        SolicitudSoporte::factory()->create(['fk_user' => $empresa->id]);

        $this->actingAs($dt)
            ->get(route('panel.soporte.index'))
            ->assertOk();
    }

    public function test_guest_is_redirected_to_panel_login(): void
    {
        $this->get(route('panel.soporte.index'))->assertRedirect(route('panel.login'));
    }

    public function test_regular_user_cannot_access_soporte_inbox(): void
    {
        $empresa = User::factory()->admin()->create(['email' => 'admin@empresa.pe']);

        $this->actingAs($empresa)
            ->get(route('panel.soporte.index'))
            ->assertForbidden();
    }

    public function test_dt_user_can_mark_solicitud_as_attended(): void
    {
        $dt = User::factory()->admin()->create(['email' => 'dt@dinamite.test']);
        $empresa = User::factory()->admin()->create();
        $solicitud = SolicitudSoporte::factory()->create(['fk_user' => $empresa->id]);

        $this->actingAs($dt)
            ->patch(route('panel.soporte.atendido', $solicitud))
            ->assertSessionHas('success');

        $this->assertTrue($solicitud->fresh()->estaAtendido());
        $this->assertNotNull($solicitud->fresh()->atendido_at);
    }

    public function test_already_attended_solicitud_returns_warning(): void
    {
        $dt = User::factory()->admin()->create(['email' => 'dt@dinamite.test']);
        $empresa = User::factory()->admin()->create();
        $solicitud = SolicitudSoporte::factory()->create(['fk_user' => $empresa->id]);
        $solicitud->marcarAtendido();

        $this->actingAs($dt)
            ->patch(route('panel.soporte.atendido', $solicitud))
            ->assertSessionHas('warning');
    }
}
