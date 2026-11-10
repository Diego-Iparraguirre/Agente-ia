<?php

namespace Tests\Feature\Demo;

use App\Http\Middleware\AsegurarAgentesDisponibles;
use App\Http\Middleware\BloquearAccionesDemo;
use App\Http\Middleware\ExpirarSesionDemo;
use App\Models\Departamento;
use App\Models\Empleado;
use App\Models\Modalidad;
use App\Models\OrigenCandidato;
use App\Models\Persona;
use App\Models\Plan;
use App\Models\Postulacion;
use App\Models\Requerimiento;
use App\Models\Rol;
use App\Models\User;
use App\Services\Demo\CuentaDemo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class DemoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'app.sitio_venta' => true,
            'demo.habilitada' => true,
            'demo.password' => 'demo1234',
            'demo.minutos_sesion' => 30,
            'demo.limite_agentes.asistente' => 2,
            'demo.multiplicador_ip' => 2,
            'services.n8n.requerimientos_webhook_url' => 'https://n8n.test/webhook/asistente',
        ]);
    }

    public function test_the_demo_button_signs_in_to_the_demo_account(): void
    {
        $this->post(route('demo.ingresar'))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('success')
            ->assertSessionHas(CuentaDemo::SESION_VISITANTE);

        $demo = User::query()->where('email', config('demo.correo'))->sole();
        $this->assertAuthenticatedAs($demo);
        $this->assertTrue($demo->esDemo());
        $this->assertTrue($demo->esAdmin());
        $this->assertDatabaseHas('auditoria', ['accion' => 'acceso.demo', 'fk_user' => $demo->id]);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('data-banner-demo', false)
            ->assertSee('Estás en modo demo · quedan 30 min.')
            ->assertSee('demo1234');

        // Signing in again reuses the same account.
        $this->post(route('logout'));
        $this->post(route('demo.ingresar'));
        $this->assertSame(1, User::query()->where('es_demo', true)->count());
    }

    public function test_the_demo_is_not_available_when_disabled(): void
    {
        config(['demo.habilitada' => false]);

        $this->post(route('demo.ingresar'))->assertNotFound();
        $this->assertGuest();
    }

    public function test_each_visitor_has_its_own_ai_quota_capped_per_ip(): void
    {
        Http::fake(['n8n.test/*' => Http::response(['output' => 'Hola'])]);

        // No plan contracted: regular users have no agents, the demo does.
        $this->assertFalse(User::factory()->admin()->create()->tieneAgentes());

        // Two visitors from the same network: 2 uses each, 4 for the IP.
        foreach (['primero', 'segundo'] as $visitante) {
            $this->nuevoVisitante();

            foreach (range(1, 2) as $intento) {
                $this->usarAsistente()->assertOk();
            }

            $this->usarAsistente()
                ->assertForbidden()
                ->assertJsonPath('message', AsegurarAgentesDisponibles::MENSAJE_LIMITE_DEMO);
        }

        // Signing in again from the same IP does not reset the quota.
        $this->nuevoVisitante();
        $this->usarAsistente()->assertForbidden();
        $this->get(route('dashboard'))->assertSee('Asistente de perfil <span class="font-semibold">0</span>', false);

        Http::assertSentCount(4);

        // Another network still has its own quota, and the quota is daily.
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.8']);
        $this->nuevoVisitante();
        $this->usarAsistente()->assertOk();

        $this->travel(1)->days();
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1']);
        $this->nuevoVisitante();
        $this->usarAsistente()->assertOk();
    }

    public function test_the_demo_session_ends_after_the_configured_minutes(): void
    {
        $this->post(route('demo.ingresar'));

        $this->travel(20)->minutes();
        $this->get(route('dashboard'))->assertOk()->assertSee('quedan 10 min.');

        $this->travel(11)->minutes();
        $this->get(route('dashboard'))
            ->assertRedirect(url('/').'#contacto')
            ->assertSessionHas('warning', ExpirarSesionDemo::MENSAJE);

        $this->assertGuest();

        // Signing in with the demo password also starts a limited visit.
        $this->post(route('login'), ['email' => config('demo.correo'), 'password' => 'demo1234']);
        $this->assertAuthenticated();
        $this->get(route('dashboard'))->assertOk()->assertSee('quedan 30 min.');
        $this->travel(31)->minutes();
        $this->getJson(route('dashboard'))->assertUnauthorized()->assertJsonPath('message', ExpirarSesionDemo::MENSAJE);
        $this->assertGuest();
    }

    public function test_the_demo_cannot_delete_disable_or_release(): void
    {
        [$requerimiento, $empleado, $contratacion] = $this->datosDePrueba();
        $demo = app(CuentaDemo::class)->usuario();

        $this->actingAs($demo)->get(route('requerimientos.index'))->assertOk()->assertDontSee('Eliminar requerimiento');
        $this->actingAs($demo)->get(route('empleados.index'))->assertOk()->assertDontSee('Deshabilitar empleado');

        $this->actingAs($demo)->from(route('requerimientos.index'))
            ->delete(route('requerimientos.destroy', $requerimiento))
            ->assertRedirect(route('requerimientos.index'))
            ->assertSessionHas('warning', BloquearAccionesDemo::MENSAJE);

        $this->actingAs($demo)->from(route('empleados.index'))
            ->patch(route('empleados.deshabilitar', $empleado))
            ->assertSessionHas('warning', BloquearAccionesDemo::MENSAJE);

        $this->actingAs($demo)->from(route('contrataciones.index'))
            ->post(route('contrataciones.liberar', $contratacion), ['motivo' => 'renuncia', 'fecha' => today()->toDateString()])
            ->assertSessionHas('warning', BloquearAccionesDemo::MENSAJE);

        $this->assertModelExists($requerimiento);
        $this->assertTrue($empleado->fresh()->activo);
        $this->assertSame(Postulacion::ESTADO_CONTRATADO, $contratacion->fresh()->estado);

        // A regular admin can still do it.
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->patch(route('empleados.deshabilitar', $empleado))->assertSessionMissing('warning');
        $this->assertFalse($empleado->fresh()->activo);
    }

    public function test_the_demo_cannot_manage_plans_users_or_its_own_account(): void
    {
        $demo = app(CuentaDemo::class)->usuario();
        $plan = Plan::query()->porNombre(Plan::SUPERIOR_MENSUAL)->firstOrFail();

        $this->assertFalse($demo->puedeGestionarPlan());
        $this->assertFalse($demo->puedeGestionarUsuarios());
        $this->assertFalse($demo->puedeAdministrarSistema());
        $this->assertFalse($demo->puedeEliminarDatos());
        $this->assertTrue($demo->puedeFirmar());

        $this->actingAs($demo)->get(route('planes.pago', $plan))->assertForbidden();
        $this->actingAs($demo)->get(route('configuracion.usuarios.index'))->assertForbidden();

        $this->actingAs($demo)->from(route('profile.edit'))
            ->delete(route('profile.destroy'), ['password' => 'demo1234'])
            ->assertSessionHas('warning', 'La cuenta demo no se puede eliminar.');

        $this->actingAs($demo)->from(route('profile.edit'))
            ->put(route('password.update'), ['current_password' => 'demo1234', 'password' => 'otra-clave-123', 'password_confirmation' => 'otra-clave-123'])
            ->assertSessionHas('warning');

        $this->assertNotNull($demo->fresh());
        $this->assertTrue(app(CuentaDemo::class)->usuario()->is($demo));
    }

    private function nuevoVisitante(): void
    {
        $this->post(route('logout'));
        $this->flushSession();
        $this->post(route('demo.ingresar'))->assertRedirect(route('dashboard'));
    }

    private function usarAsistente(): TestResponse
    {
        return $this->postJson(route('requerimientos.asistente'), ['sessionId' => 'demo', 'chatInput' => 'Hola']);
    }

    /**
     * @return array{0: Requerimiento, 1: Empleado, 2: Postulacion}
     */
    private function datosDePrueba(): array
    {
        $rol = Rol::forceCreate(['id' => Rol::RECLUTADOR, 'nombre_rol' => 'Reclutador']);
        $persona = Persona::create(['nombres' => 'Ana', 'apellidos' => 'Pérez', 'celular' => '987654321']);
        $empleado = Empleado::create(['fk_persona' => $persona->id, 'fk_rol' => $rol->id]);
        $requerimiento = Requerimiento::create([
            'titulo' => 'Backend', 'fk_empleado' => $empleado->id, 'estado' => 'pendiente', 'cantidad_vacantes' => 1,
            'fk_departamento' => Departamento::create(['nombre_departamento' => 'TI'])->id,
            'fk_modalidad' => Modalidad::create(['nombre_modalidad' => 'Remoto'])->id,
        ]);
        $firmado = Requerimiento::create([...$requerimiento->only(['titulo', 'fk_empleado', 'cantidad_vacantes', 'fk_departamento', 'fk_modalidad']), 'estado' => 'firmado']);
        $contratacion = Postulacion::create([
            'fk_persona' => $persona->id,
            'fk_requerimiento' => $firmado->id,
            'fk_origen' => OrigenCandidato::idPorNombre(OrigenCandidato::INTERNO),
            'estado' => Postulacion::ESTADO_CONTRATADO,
        ]);

        return [$requerimiento, $empleado, $contratacion];
    }
}
