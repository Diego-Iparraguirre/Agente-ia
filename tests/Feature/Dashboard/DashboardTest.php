<?php

namespace Tests\Feature\Dashboard;

use App\Models\CandidatoExterno;
use App\Models\Departamento;
use App\Models\Empleado;
use App\Models\Empresa;
use App\Models\FirmaRequerimiento;
use App\Models\Modalidad;
use App\Models\OrigenCandidato;
use App\Models\Persona;
use App\Models\Postulacion;
use App\Models\Requerimiento;
use App\Models\Rol;
use App\Models\User;
use App\Services\Dashboard\MetricasDashboard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create(['name' => 'Diego Miguel']);
    }

    public function test_guests_are_redirected_to_login(): void
    {
        auth()->logout();

        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_empty_system_shows_the_setup_checklist_and_empty_states(): void
    {
        $this->actingAs($this->admin)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Diego')
            ->assertSee('Primeros pasos')
            ->assertSee('0 de 4 completados')
            ->assertSee('Registra los datos de la empresa')
            ->assertSee('Todo al día: no hay pendientes urgentes.')
            ->assertSee('Sin postulaciones en este periodo.')
            ->assertSee('Ningún requerimiento se completó en este periodo.')
            ->assertSee('data-dinamico="analitica"', false)
            ->assertSee('Actividad reciente');
    }

    public function test_indicators_warnings_deadlines_and_analytics(): void
    {
        $reclutador = $this->reclutador();

        $abierto = $this->requerimiento($reclutador, 'firmado', vacantes: 3, fechaLimite: today()->addDays(3));
        $vencido = $this->requerimiento($reclutador, 'firmado', vacantes: 1, fechaLimite: today()->subDays(2), titulo: 'Analista vencido');
        $this->requerimiento($reclutador, 'pendiente', vacantes: 2);
        $cerrado = $this->requerimiento($reclutador, 'completo', vacantes: 1);
        FirmaRequerimiento::create(['fk_requerimiento' => $cerrado->id, 'fk_user' => $this->admin->id, 'hash' => hash('sha256', 'c')])
            ->forceFill(['created_at' => now()->subDays(12)])->save();
        $cerrado->update(['completado_at' => now()->subDays(2)]);

        // Pipeline of the open requirement: 4 applicants, 2 evaluated (1 hired).
        $this->postulacion($abierto, OrigenCandidato::CV, Postulacion::ESTADO_INICIAL);
        $this->postulacion($abierto, OrigenCandidato::LINKEDIN, Postulacion::ESTADO_INICIAL);
        $this->postulacion($abierto, OrigenCandidato::CV, Postulacion::ESTADO_EVALUADO);
        $this->postulacion($abierto, OrigenCandidato::CV, Postulacion::ESTADO_CONTRATADO);

        $html = $this->actingAs($this->admin)->get(route('dashboard'))->assertOk()->getContent();

        $indicadores = app(MetricasDashboard::class)->indicadores('30');
        $this->assertSame(2, $indicadores['abiertos']);
        $this->assertSame(1, $indicadores['pendientes']);
        $this->assertSame(3, $indicadores['vacantes_por_cubrir']);
        $this->assertSame(4, $indicadores['vacantes_totales']);
        $this->assertSame(1, $indicadores['contrataciones']);

        $this->assertStringContainsString('1 requerimiento superó su fecha límite', $html);
        $this->assertStringContainsString('1 requerimiento vence en los próximos 7 días.', $html);
        $this->assertStringContainsString('1 requerimiento espera tu firma.', $html);
        $this->assertStringContainsString('Venció hace 2 días', $html);
        $this->assertStringContainsString('En 3 días', $html);
        $this->assertLessThan(strpos($html, $abierto->titulo), strpos($html, 'Analista vencido'));
        $this->assertStringContainsString('1 de 3 vacantes', $html);

        // Funnel: 4 → 2 (50%) → 1 (25%); CV: 3 applicants, 1 hired (33%).
        $this->assertStringContainsString('Evaluados: 2 (50% de los postulantes)', $html);
        $this->assertStringContainsString('Contratados: 1 (25% de los postulantes)', $html);
        $this->assertStringContainsString('CV: 3 postulantes, 1 contratados (33%)', $html);
        $this->assertStringContainsString('LinkedIn: 1 postulantes, 0 contratados (0%)', $html);

        // Time to hire: signed 12 days ago, completed 2 days ago.
        $this->assertSame(10, app(MetricasDashboard::class)->tiempoContratacion('30')['promedio']);

        // Setup: catalogs and a recruiter exist and a requirement was signed; company missing.
        $this->assertStringContainsString('3 de 4 completados', $html);
        $this->assertNotNull($vencido);
    }

    public function test_period_filter_changes_activity_figures(): void
    {
        $requerimiento = $this->requerimiento($this->reclutador(), 'firmado', vacantes: 5);
        $antigua = $this->postulacion($requerimiento, OrigenCandidato::CV, Postulacion::ESTADO_CONTRATADO);
        Postulacion::query()->whereKey($antigua->id)->update(['created_at' => now()->subDays(60), 'updated_at' => now()->subDays(60), 'contratado_at' => now()->subDays(60)]);

        $metricas = app(MetricasDashboard::class);

        $this->assertSame(0, $metricas->indicadores('30')['contrataciones']);
        $this->assertSame(1, $metricas->indicadores('30')['contrataciones_anterior']);
        $this->assertSame(1, $metricas->indicadores('90')['contrataciones']);
        $this->assertSame(0, $metricas->embudo('30')[0]['total']);
        $this->assertSame(1, $metricas->embudo('90')[0]['total']);
        $this->assertSame('30', $metricas->periodoValido('invalido'));

        $this->actingAs($this->admin)->get(route('dashboard', ['periodo' => '90']))
            ->assertOk()
            ->assertSee('value="90" class="sr-only" checked', false)
            ->assertSee('últimos 90 días');
    }

    public function test_recruiters_do_not_see_admin_blocks(): void
    {
        $this->requerimiento($this->reclutador(), 'pendiente', vacantes: 1);
        Empresa::guardarPerfil(['tipo_documento' => 'RUC', 'numero_documento' => '20512345678', 'razon_social' => 'X', 'direccion' => 'Y', 'correo' => 'x@y.pe']);

        $this->actingAs(User::factory()->reclutador()->create())->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('espera tu firma')
            ->assertDontSee('Actividad reciente')
            ->assertSee('Pendientes de firma');
    }

    public function test_setup_checklist_disappears_when_complete(): void
    {
        $reclutador = $this->reclutador();
        $this->requerimiento($reclutador, 'firmado', vacantes: 1);
        Empresa::guardarPerfil(['tipo_documento' => 'RUC', 'numero_documento' => '20512345678', 'razon_social' => 'X', 'direccion' => 'Y', 'correo' => 'x@y.pe']);

        $this->actingAs($this->admin)->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('data-primeros-pasos', false);
    }

    private function reclutador(): Empleado
    {
        Rol::query()->updateOrInsert(['id' => Rol::RECLUTADOR], ['nombre_rol' => 'Reclutador']);
        $persona = Persona::create(['nombres' => 'Rosa', 'apellidos' => 'Reclutadora', 'celular' => '987654321']);

        return Empleado::create(['fk_persona' => $persona->id, 'fk_rol' => Rol::RECLUTADOR, 'activo' => true]);
    }

    private function requerimiento(Empleado $reclutador, string $estado, int $vacantes, $fechaLimite = null, string $titulo = ''): Requerimiento
    {
        return Requerimiento::create([
            'titulo' => $titulo !== '' ? $titulo : 'Puesto '.uniqid(),
            'fk_empleado' => $reclutador->id,
            'estado' => $estado,
            'cantidad_vacantes' => $vacantes,
            'fecha_limite' => $fechaLimite,
            'fk_departamento' => Departamento::firstOrCreate(['nombre_departamento' => 'Tecnología'])->id,
            'fk_modalidad' => Modalidad::firstOrCreate(['nombre_modalidad' => 'Remoto'])->id,
        ]);
    }

    private function postulacion(Requerimiento $requerimiento, string $origen, string $estado): Postulacion
    {
        return Postulacion::create([
            'fk_candidato' => CandidatoExterno::create(['nombres' => 'Candidato '.uniqid()])->id,
            'fk_requerimiento' => $requerimiento->id,
            'fk_origen' => OrigenCandidato::idPorNombre($origen),
            'estado' => $estado,
        ]);
    }
}
