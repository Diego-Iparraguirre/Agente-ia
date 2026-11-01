<?php

namespace Tests\Feature\Configuracion;

use App\Models\User;
use App\Services\Configuracion\Ajustes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class IntegracionesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();

        config([
            'services.n8n.requerimientos_webhook_url' => 'http://env.test/webhook/asistente',
            'services.n8n.postulaciones_cv_webhook_url' => null,
            'services.n8n.postulaciones_linkedin_webhook_url' => null,
            'services.n8n.postulaciones_linkedin_timeout' => 90,
        ]);

        // Re-capture the .env fallback with the test values.
        $this->app->forgetInstance(Ajustes::class);
        app(Ajustes::class)->aplicar();

        $this->admin = User::factory()->admin()->create();
        $this->actingAs($this->admin);
    }

    public function test_page_shows_the_origin_of_each_integration(): void
    {
        $this->get(route('configuracion.integraciones.index'))
            ->assertOk()
            ->assertSee('Asistente de perfil')
            ->assertSee('Extracción de CV')
            ->assertSee('Escaneo de LinkedIn')
            ->assertSee('Desde .env')
            ->assertSee('Sin configurar')
            ->assertSee('N8N_POSTULACIONES_CV_WEBHOOK_URL')
            ->assertSee('no ejecuta el workflow', false);
    }

    public function test_saved_values_override_env_and_empty_values_fall_back(): void
    {
        $this->put(route('configuracion.integraciones.update'), [
            'requerimientos_webhook_url' => '',
            'postulaciones_cv_webhook_url' => 'http://n8n.local:5678/webhook/cv',
            'postulaciones_linkedin_webhook_url' => 'http://n8n.local:5678/webhook/postulaciones-linkedin',
            'timeout' => 120,
        ])->assertSessionHas('success');

        $this->assertSame('http://n8n.local:5678/webhook/cv', config('services.n8n.postulaciones_cv_webhook_url'));
        $this->assertSame(120, config('services.n8n.postulaciones_linkedin_timeout'));
        $this->assertSame('http://env.test/webhook/asistente', config('services.n8n.requerimientos_webhook_url'));
        $this->assertDatabaseHas('ajuste', ['clave' => 'n8n.postulaciones_cv_webhook_url', 'valor' => 'http://n8n.local:5678/webhook/cv']);
        $this->assertDatabaseHas('auditoria', ['accion' => 'configuracion.integraciones']);

        // The override survives a new boot (new request).
        $this->app->forgetInstance(Ajustes::class);
        config(['services.n8n.postulaciones_cv_webhook_url' => null]);
        app(Ajustes::class)->aplicar();
        $this->assertSame('http://n8n.local:5678/webhook/cv', config('services.n8n.postulaciones_cv_webhook_url'));

        $this->get(route('configuracion.integraciones.index'))->assertSee('Configurado aquí');

        // Clearing the field goes back to .env (null here).
        $this->put(route('configuracion.integraciones.update'), [
            'postulaciones_cv_webhook_url' => '',
            'postulaciones_linkedin_webhook_url' => 'http://n8n.local:5678/webhook/postulaciones-linkedin',
            'timeout' => 120,
        ])->assertSessionHas('success', fn (string $m): bool => str_contains($m, 'Extracción de CV (vuelve al .env)'));

        $this->assertNull(config('services.n8n.postulaciones_cv_webhook_url'));
        $this->assertDatabaseMissing('ajuste', ['clave' => 'n8n.postulaciones_cv_webhook_url']);
    }

    public function test_values_are_validated(): void
    {
        $this->put(route('configuracion.integraciones.update'), [
            'postulaciones_cv_webhook_url' => 'ftp://servidor/archivo',
            'timeout' => 5,
        ])->assertSessionHasErrors([
            'postulaciones_cv_webhook_url' => 'Debe ser una URL válida que empiece con http:// o https://.',
            'timeout' => 'El tiempo de espera mínimo es 10 segundos.',
        ]);

        $this->assertDatabaseCount('ajuste', 0);
    }

    public function test_connection_test_only_calls_the_n8n_health_endpoint(): void
    {
        Http::fake(['n8n.local:5678/healthz' => Http::response(['status' => 'ok'])]);

        $this->postJson(route('configuracion.integraciones.probar'), ['url' => 'http://n8n.local:5678/webhook/postulaciones-linkedin'])
            ->assertOk()
            ->assertJsonPath('ok', true);

        Http::assertSent(fn (ClientRequest $request): bool => $request->url() === 'http://n8n.local:5678/healthz' && $request->method() === 'GET');
        Http::assertSentCount(1);
    }

    public function test_connection_test_reports_failures(): void
    {
        Http::fake(['caido.local/*' => fn () => throw new ConnectionException('timeout')]);

        $this->postJson(route('configuracion.integraciones.probar'), ['url' => 'http://caido.local/webhook/cv'])
            ->assertOk()
            ->assertJsonPath('ok', false)
            ->assertJsonPath('mensaje', 'No se pudo conectar con http://caido.local. Verifica que n8n esté en ejecución y que la dirección sea correcta.');

        $this->postJson(route('configuracion.integraciones.probar'), ['url' => 'javascript:alert(1)'])
            ->assertStatus(422);
    }

    public function test_recruiters_cannot_manage_integrations(): void
    {
        $this->actingAs(User::factory()->reclutador()->create());

        $this->get(route('configuracion.integraciones.index'))->assertForbidden();
        $this->put(route('configuracion.integraciones.update'), ['timeout' => 60])->assertForbidden();
        $this->postJson(route('configuracion.integraciones.probar'), ['url' => 'http://n8n.local'])->assertForbidden();
    }
}
