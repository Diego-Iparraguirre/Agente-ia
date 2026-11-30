<?php

namespace Tests\Feature;

use App\Models\SolicitudSoporte;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SolicitudSoporteTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_view_support_form(): void
    {
        $user = User::factory()->admin()->create();

        $this->actingAs($user)->get(route('soporte.create'))->assertOk();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('soporte.create'))->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_submit_support_ticket(): void
    {
        $user = User::factory()->admin()->create();

        $this->actingAs($user)
            ->post(route('soporte.store'), [
                'tipo' => SolicitudSoporte::TIPO_SOPORTE,
                'asunto' => 'Error al generar reporte',
                'mensaje' => 'Cuando intento generar el reporte de postulaciones aparece un error 500.',
            ])
            ->assertSessionHas('success');

        $this->assertDatabaseHas('solicitud_soporte', [
            'fk_user' => $user->id,
            'tipo' => SolicitudSoporte::TIPO_SOPORTE,
            'asunto' => 'Error al generar reporte',
            'estado' => SolicitudSoporte::PENDIENTE,
        ]);
    }

    public function test_support_ticket_requires_valid_input(): void
    {
        $user = User::factory()->admin()->create();

        $this->actingAs($user)
            ->post(route('soporte.store'), [])
            ->assertSessionHasErrors(['tipo', 'asunto', 'mensaje']);

        $this->assertDatabaseCount('solicitud_soporte', 0);
    }

    public function test_mensaje_must_have_minimum_length(): void
    {
        $user = User::factory()->admin()->create();

        $this->actingAs($user)
            ->post(route('soporte.store'), [
                'tipo' => SolicitudSoporte::TIPO_CONSULTA,
                'asunto' => 'Consulta',
                'mensaje' => 'Corto',
            ])
            ->assertSessionHasErrors('mensaje');
    }
}
