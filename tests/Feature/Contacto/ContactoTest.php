<?php

namespace Tests\Feature\Contacto;

use App\Mail\Contacto\NuevaSolicitudContacto;
use App\Models\Plan;
use App\Models\SolicitudContacto;
use App\Models\User;
use App\Services\Demo\CuentaDemo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ContactoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        config(['services.ventas.correo' => 'ventas@dinamite.test']);
    }

    public function test_a_visitor_sends_a_contact_request_and_sales_is_notified(): void
    {
        $superior = Plan::query()->porNombre(Plan::SUPERIOR_MENSUAL)->firstOrFail();

        $this->post(route('contacto.store'), $this->datos(['fk_plan' => $superior->id, 'celular' => '+51 987 654 321']))
            ->assertRedirect(url('/').'#contacto')
            ->assertSessionHas('success', '¡Gracias! Recibimos tu solicitud y te contactaremos pronto.');

        $solicitud = SolicitudContacto::query()->sole();
        $this->assertSame('Comercial Andina', $solicitud->empresa);
        $this->assertSame('987654321', $solicitud->celular);
        $this->assertTrue($solicitud->plan->is($superior));
        $this->assertFalse($solicitud->atendido);

        Mail::assertSent(NuevaSolicitudContacto::class, fn (NuevaSolicitudContacto $mail): bool => $mail->hasTo('ventas@dinamite.test')
            && $mail->solicitud->is($solicitud)
            && $mail->hasReplyTo('ana@andina.pe'));
    }

    public function test_the_request_is_saved_even_without_a_sales_inbox(): void
    {
        config(['services.ventas.correo' => null]);

        $this->post(route('contacto.store'), $this->datos())->assertSessionHas('success');

        $this->assertDatabaseCount('solicitud_contacto', 1);
        Mail::assertNothingSent();
    }

    public function test_the_contact_form_is_validated(): void
    {
        $this->from('/')
            ->post(route('contacto.store'), $this->datos([
                'correo' => 'no-es-correo',
                'celular' => '123',
                'mensaje' => 'Hola',
                'politica_privacidad' => null,
            ]))
            ->assertRedirect('/')
            ->assertSessionHasErrorsIn('contacto', ['correo', 'celular', 'mensaje', 'politica_privacidad']);

        $this->assertDatabaseCount('solicitud_contacto', 0);
    }

    public function test_bots_that_fill_the_honeypot_are_ignored(): void
    {
        $this->post(route('contacto.store'), $this->datos(['sitio_web' => 'https://spam.test']))
            ->assertSessionHas('success');

        $this->assertDatabaseCount('solicitud_contacto', 0);
        Mail::assertNothingSent();
    }

    public function test_only_admins_see_the_requests_and_mark_them_as_attended(): void
    {
        $solicitud = SolicitudContacto::create($this->datos());
        $admin = User::factory()->admin()->create();

        foreach ([User::factory()->reclutador()->create(), app(CuentaDemo::class)->usuario()] as $usuario) {
            $this->actingAs($usuario)->get(route('configuracion.contacto.index'))->assertForbidden();
            $this->actingAs($usuario)->patch(route('configuracion.contacto.atendido', $solicitud))->assertForbidden();
        }

        $this->actingAs($admin)->get(route('configuracion.index'))
            ->assertOk()
            ->assertSee('Solicitudes de contacto');

        $this->actingAs($admin)->get(route('configuracion.contacto.index'))
            ->assertOk()
            ->assertSee('Comercial Andina')
            ->assertSee('ana@andina.pe')
            ->assertSee('Marcar atendida');

        $this->actingAs($admin)->patch(route('configuracion.contacto.atendido', $solicitud))
            ->assertSessionHas('success');

        $this->assertTrue($solicitud->fresh()->atendido);
        $this->assertNotNull($solicitud->fresh()->atendido_at);
        $this->assertDatabaseHas('auditoria', ['accion' => 'contacto.atendido', 'fk_user' => $admin->id]);

        $this->actingAs($admin)->get(route('configuracion.contacto.index'))
            ->assertOk()
            ->assertSee('No hay solicitudes pendientes.');

        $this->actingAs($admin)->get(route('configuracion.contacto.index', ['estado' => 'atendidas']))
            ->assertOk()
            ->assertSee('Comercial Andina')
            ->assertSee('Atendida el');
    }

    /**
     * @param  array<string, mixed>  $cambios
     * @return array<string, mixed>
     */
    private function datos(array $cambios = []): array
    {
        return array_merge([
            'nombres' => 'Ana Pérez',
            'empresa' => 'Comercial Andina',
            'correo' => 'ana@andina.pe',
            'celular' => '987654321',
            'mensaje' => 'Queremos ordenar nuestros procesos de selección.',
            'politica_privacidad' => '1',
        ], $cambios);
    }
}
