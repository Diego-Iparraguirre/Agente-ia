<?php

namespace Tests\Feature\Plan;

use App\Http\Middleware\AsegurarAgentesDisponibles;
use App\Jobs\Postulacion\EscanearLinkedinJob;
use App\Models\Departamento;
use App\Models\Empleado;
use App\Models\EscaneoLinkedin;
use App\Models\Modalidad;
use App\Models\Pago;
use App\Models\Persona;
use App\Models\Plan;
use App\Models\Requerimiento;
use App\Models\Rol;
use App\Models\Suscripcion;
use App\Models\User;
use App\Services\Plan\PlanOrganizacion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\ConPlanPremium;
use Tests\TestCase;

class PlanTest extends TestCase
{
    use ConPlanPremium;
    use RefreshDatabase;

    private User $admin;

    private User $reclutador;

    private Plan $premium;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Http::preventStrayRequests();

        $this->admin = User::factory()->admin()->create();
        $this->reclutador = User::factory()->reclutador()->create();
        $this->premium = Plan::query()->porNombre(Plan::PREMIUM)->firstOrFail();

        config([
            'services.n8n.requerimientos_webhook_url' => 'https://n8n.test/webhook/asistente',
            'services.n8n.postulaciones_cv_webhook_url' => 'https://n8n.test/webhook/cv',
            'services.n8n.postulaciones_linkedin_webhook_url' => 'https://n8n.test/webhook/linkedin',
        ]);
    }

    public function test_plans_are_seeded_and_the_organization_starts_on_the_free_plan(): void
    {
        $this->assertSame(['Gratuito', 'Premium'], Plan::query()->orderBy('precio')->pluck('nombre_plan')->all());
        $this->assertFalse(Plan::query()->porNombre(Plan::GRATUITO)->firstOrFail()->permiteAgentes());
        $this->assertTrue($this->premium->permiteAgentes());

        $this->assertSame(Plan::GRATUITO, app(PlanOrganizacion::class)->planActual()->nombre_plan);
        $this->assertFalse($this->admin->tieneAgentes());
        $this->assertFalse($this->reclutador->tieneAgentes());

        $this->actingAs($this->admin)->get(route('planes.index'))
            ->assertOk()
            ->assertSee('Planes y pagos')
            ->assertSee('Sin agentes')
            ->assertSee('Mejorar a Premium')
            ->assertSee('S/ 49.90')
            ->assertSee('Historial de pagos');
    }

    public function test_agents_are_blocked_for_every_user_on_the_free_plan(): void
    {
        $requerimiento = $this->crearRequerimiento();

        foreach ([$this->admin, $this->reclutador] as $usuario) {
            $this->actingAs($usuario);

            $this->get(route('requerimientos.create'))
                ->assertOk()
                ->assertSee('Asistente de perfil con IA')
                ->assertDontSee('n8n.test', false);

            $this->get(route('postulaciones.show', $requerimiento))
                ->assertOk()
                ->assertSee('data-bloqueo-premium', false)
                ->assertDontSee('Iniciar escaneo');

            $this->from(route('postulaciones.show', $requerimiento))
                ->post(route('postulaciones.cv.store', $requerimiento), [
                    'cv' => UploadedFile::fake()->create('cv.pdf', 100, 'application/pdf'),
                ])
                ->assertRedirect(route('postulaciones.show', $requerimiento))
                ->assertSessionHas('warning', AsegurarAgentesDisponibles::MENSAJE);

            $this->post(route('postulaciones.linkedin.escanear', $requerimiento))
                ->assertSessionHas('warning', AsegurarAgentesDisponibles::MENSAJE);

            $this->postJson(route('requerimientos.asistente'), ['sessionId' => 'abc', 'chatInput' => 'Hola'])
                ->assertForbidden()
                ->assertJsonPath('message', AsegurarAgentesDisponibles::MENSAJE);
        }

        Http::assertNothingSent();
        $this->assertDatabaseCount('postulacion', 0);
        $this->assertDatabaseCount('escaneo_linkedin', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_admin_simulated_yape_payment_unlocks_agents_for_the_whole_organization(): void
    {
        $this->actingAs($this->admin)->get(route('planes.pago', $this->premium))
            ->assertOk()
            ->assertSee('Pago simulado')
            ->assertSee('QR ficticio')
            ->assertSee('Tarjeta de prueba')
            ->assertSee('data:image/svg+xml;base64,', false);

        $this->actingAs($this->admin)
            ->post(route('planes.pago.confirmar', $this->premium), [
                'metodo' => 'yape',
                'celular' => '987 654 678',
                'codigo_operacion' => '123456',
            ])
            ->assertRedirect(route('planes.index'))
            ->assertSessionHas('success');

        $this->olvidarPlanResuelto();

        $suscripcion = Suscripcion::vigente();
        $this->assertTrue($suscripcion->plan->is($this->premium));
        $this->assertSame($this->admin->id, $suscripcion->fk_user);

        $pago = Pago::query()->firstOrFail();
        $this->assertSame(Pago::METODO_YAPE, $pago->metodo);
        $this->assertSame('49.90', $pago->monto);
        $this->assertSame('987654678', $pago->telefono_yape);
        $this->assertSame('Yape •••• 678 · Op. 123456', $pago->referencia);
        $this->assertStringStartsWith('SIM-', $pago->transaccion_id);
        $this->assertTrue($pago->estado);

        // The subscription is global: the recruiter gets the agents too.
        $this->assertTrue($this->reclutador->fresh()->tieneAgentes());

        $this->actingAs($this->reclutador)->get(route('requerimientos.create'))
            ->assertOk()
            ->assertDontSee('Asistente de perfil con IA')
            ->assertSee(str_replace('/', '\\/', route('requerimientos.asistente')), false);

        $this->actingAs($this->admin)->get(route('planes.index'))
            ->assertOk()
            ->assertSee('Agentes activos')
            ->assertSee('Volver al plan gratuito')
            ->assertSee($pago->transaccion_id);
    }

    public function test_card_payment_only_stores_a_masked_reference(): void
    {
        $this->actingAs($this->admin)
            ->post(route('planes.pago.confirmar', $this->premium), [
                'metodo' => 'tarjeta',
                'numero_tarjeta' => '4242 4242 4242 4242',
                'nombre_titular' => 'Diego Prueba',
                'vencimiento' => '12/'.now()->addYears(2)->format('y'),
                'cvv' => '123',
            ])
            ->assertRedirect(route('planes.index'))
            ->assertSessionHas('success');

        $pago = Pago::query()->firstOrFail();
        $this->assertSame(Pago::METODO_TARJETA, $pago->metodo);
        $this->assertSame('Visa •••• 4242', $pago->referencia);
        $this->assertNull($pago->telefono_yape);

        $fila = json_encode(DB::table('pago')->first());
        $this->assertStringNotContainsString('4242424242424242', $fila);
        $this->assertStringNotContainsString('Diego Prueba', $fila);
    }

    public function test_payment_data_is_validated(): void
    {
        $this->actingAs($this->admin)->from(route('planes.pago', $this->premium));

        $this->post(route('planes.pago.confirmar', $this->premium), ['metodo' => 'yape'])
            ->assertSessionHasErrors(['celular', 'codigo_operacion']);

        $this->post(route('planes.pago.confirmar', $this->premium), [
            'metodo' => 'plin', 'celular' => '812345678', 'codigo_operacion' => '12',
        ])->assertSessionHasErrors(['celular', 'codigo_operacion']);

        $this->post(route('planes.pago.confirmar', $this->premium), [
            'metodo' => 'tarjeta', 'numero_tarjeta' => '4242', 'nombre_titular' => 'X', 'vencimiento' => '01/20', 'cvv' => '1',
        ])->assertSessionHasErrors([
            'numero_tarjeta',
            'vencimiento' => 'La tarjeta está vencida.',
            'cvv',
        ]);

        $this->post(route('planes.pago.confirmar', $this->premium), ['metodo' => 'bitcoin'])
            ->assertSessionHasErrors('metodo');

        $this->assertDatabaseCount('pago', 0);
        $this->assertDatabaseCount('suscripcion', 0);
    }

    public function test_only_admins_can_contract_or_change_the_plan(): void
    {
        $this->actingAs($this->reclutador);

        $this->get(route('planes.index'))
            ->assertOk()
            ->assertSee('Solicita la mejora al plan Premium al administrador')
            ->assertDontSee('Mejorar a Premium')
            ->assertDontSee('Historial de pagos');

        $this->get(route('planes.pago', $this->premium))->assertForbidden();
        $this->post(route('planes.pago.confirmar', $this->premium), [
            'metodo' => 'yape', 'celular' => '987654321', 'codigo_operacion' => '123456',
        ])->assertForbidden();
        $this->post(route('planes.gratuito'))->assertForbidden();

        $this->assertDatabaseCount('suscripcion', 0);
    }

    public function test_the_current_or_free_plan_cannot_be_paid(): void
    {
        $gratuito = Plan::query()->porNombre(Plan::GRATUITO)->firstOrFail();

        $this->actingAs($this->admin)->get(route('planes.pago', $gratuito))
            ->assertRedirect(route('planes.index'))
            ->assertSessionHas('warning', 'El plan gratuito no requiere pago.');

        $this->activarPlanPremium($this->admin);

        $this->actingAs($this->admin)->get(route('planes.pago', $this->premium))
            ->assertRedirect(route('planes.index'))
            ->assertSessionHas('warning', 'La organización ya tiene el plan Premium activo.');
    }

    public function test_admin_can_downgrade_to_free_and_agents_are_locked_again(): void
    {
        $this->activarPlanPremium($this->admin);
        $this->assertTrue($this->reclutador->tieneAgentes());

        $this->actingAs($this->admin)->post(route('planes.gratuito'))
            ->assertRedirect(route('planes.index'))
            ->assertSessionHas('success');

        $this->olvidarPlanResuelto();

        $this->assertSame(Plan::GRATUITO, app(PlanOrganizacion::class)->planActual()->nombre_plan);
        $this->assertFalse($this->reclutador->tieneAgentes());
        $this->assertSame(1, Suscripcion::query()->activas()->count());

        $this->actingAs($this->reclutador)
            ->postJson(route('requerimientos.asistente'), ['sessionId' => 'abc', 'chatInput' => 'Hola'])
            ->assertForbidden();

        $this->actingAs($this->admin)->post(route('planes.gratuito'))
            ->assertSessionHas('warning', 'La organización ya está en el plan gratuito.');
    }

    public function test_assistant_proxy_forwards_the_chat_to_n8n_on_premium(): void
    {
        $this->activarPlanPremium($this->admin);

        Http::fake(['n8n.test/*' => Http::response(['output' => 'Hola, ¿qué puesto necesitas cubrir?'])]);

        $this->actingAs($this->reclutador)
            ->postJson(route('requerimientos.asistente'), [
                'action' => 'sendMessage',
                'sessionId' => 'sesion-1',
                'chatInput' => 'Necesito un desarrollador',
            ])
            ->assertOk()
            ->assertJsonPath('output', 'Hola, ¿qué puesto necesitas cubrir?');

        Http::assertSent(fn (ClientRequest $request): bool => $request->url() === 'https://n8n.test/webhook/asistente'
            && $request['sessionId'] === 'sesion-1'
            && $request['chatInput'] === 'Necesito un desarrollador');

        config(['services.n8n.requerimientos_webhook_url' => null]);

        $this->actingAs($this->reclutador)
            ->postJson(route('requerimientos.asistente'), ['sessionId' => 'sesion-1', 'chatInput' => 'Hola'])
            ->assertStatus(503);
    }

    public function test_a_queued_linkedin_scan_fails_if_the_plan_is_downgraded(): void
    {
        Queue::fake();
        $this->activarPlanPremium($this->admin);

        $requerimiento = $this->crearRequerimiento();

        $this->actingAs($this->reclutador)
            ->post(route('postulaciones.linkedin.escanear', $requerimiento))
            ->assertSessionHas('success');

        app(PlanOrganizacion::class)->volverAGratuito($this->admin);
        $this->olvidarPlanResuelto();

        app()->call([new EscanearLinkedinJob(EscaneoLinkedin::query()->firstOrFail()), 'handle']);

        Http::assertNothingSent();
        $escaneo = EscaneoLinkedin::query()->firstOrFail();
        $this->assertSame(EscaneoLinkedin::FALLIDO, $escaneo->estado);
        $this->assertSame(AsegurarAgentesDisponibles::MENSAJE, $escaneo->mensaje);
    }

    public function test_sidebar_shows_the_organization_plan(): void
    {
        $this->actingAs($this->reclutador)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Plan de la organización', false)
            ->assertSee('Gratuito');

        $this->activarPlanPremium($this->admin);

        $this->actingAs($this->reclutador)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Premium');
    }

    private function crearRequerimiento(): Requerimiento
    {
        $rol = Rol::forceCreate(['id' => Rol::RECLUTADOR, 'nombre_rol' => 'Reclutador']);
        $persona = Persona::create(['nombres' => 'Rosa', 'apellidos' => 'Reclutadora', 'celular' => '999999999']);
        $empleado = Empleado::create(['fk_persona' => $persona->id, 'fk_rol' => $rol->id, 'activo' => true]);

        return Requerimiento::create([
            'titulo' => 'Desarrollador Backend',
            'fk_empleado' => $empleado->id,
            'detalles' => ['habilidades_tecnicas' => ['PHP'], 'habilidades_blandas' => []],
            'estado' => 'firmado',
            'cantidad_vacantes' => 1,
            'fk_departamento' => Departamento::create(['nombre_departamento' => 'Tecnología'])->id,
            'fk_modalidad' => Modalidad::create(['nombre_modalidad' => 'Remoto'])->id,
        ]);
    }
}
