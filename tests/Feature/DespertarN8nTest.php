<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DespertarN8nTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        config([
            'services.n8n.despertar' => true,
            'services.n8n.postulaciones_cv_webhook_url' => 'http://n8n.test:5678/webhook/extraer-cv',
        ]);
    }

    public function test_signed_in_visits_wake_n8n_only_once_in_a_while(): void
    {
        Http::fake(['n8n.test:5678/*' => Http::response()]);
        $this->actingAs(User::factory()->admin()->create());

        $this->get('/profile')->assertOk();
        $this->get('/profile')->assertOk();

        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request): bool => $request->url() === 'http://n8n.test:5678/healthz');
    }

    public function test_login_page_wakes_n8n_but_the_public_landing_does_not(): void
    {
        Http::fake(['n8n.test:5678/*' => Http::response()]);

        $this->get('/')->assertOk();
        Http::assertNothingSent();

        $this->get('/login')->assertOk();
        Http::assertSentCount(1);
    }

    public function test_nothing_is_sent_when_the_option_is_off(): void
    {
        config(['services.n8n.despertar' => false]);
        Http::fake();

        $this->get('/login')->assertOk();

        Http::assertNothingSent();
    }

    public function test_page_still_loads_when_n8n_does_not_answer(): void
    {
        Http::fake(['n8n.test:5678/*' => Http::failedConnection()]);

        $this->get('/login')->assertOk();

        Http::assertSentCount(1);
    }
}
