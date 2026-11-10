<?php

namespace Tests\Feature\Contratacion;

use App\Models\ActaContratacion;
use App\Models\Auditoria;
use App\Models\Departamento;
use App\Models\Empleado;
use App\Models\Modalidad;
use App\Models\OrigenCandidato;
use App\Models\Persona;
use App\Models\Postulacion;
use App\Models\Requerimiento;
use App\Models\Rol;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ContratacionTest extends TestCase
{
    use RefreshDatabase;

    private Rol $rol;

    private Empleado $reclutador;

    private Departamento $departamento;

    private Modalidad $modalidad;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->reclutador()->create());

        $this->rol = Rol::create(['nombre_rol' => 'Colaborador']);
        $this->departamento = Departamento::create(['nombre_departamento' => 'Tecnología']);
        $this->modalidad = Modalidad::create(['nombre_modalidad' => 'Remoto']);
        $this->reclutador = $this->crearEmpleado('Rosa', 'Reclutadora');
    }

    public function test_hiring_stores_the_hire_date_and_optional_contract_end(): void
    {
        $requerimiento = $this->crearRequerimiento();
        $postulacion = $this->crearPostulacion($requerimiento, Postulacion::ESTADO_EVALUADO);
        $fin = today()->addMonths(3)->toDateString();

        $this->post(route('postulaciones.contratar', $postulacion), ['fin_contrato' => $fin])->assertRedirect();

        $postulacion->refresh();
        $this->assertSame(Postulacion::ESTADO_CONTRATADO, $postulacion->estado);
        $this->assertNotNull($postulacion->contratado_at);
        $this->assertSame($fin, $postulacion->fin_contrato->toDateString());
    }

    public function test_contract_end_cannot_be_in_the_past_when_hiring(): void
    {
        $postulacion = $this->crearPostulacion($this->crearRequerimiento(), Postulacion::ESTADO_EVALUADO);

        $this->post(route('postulaciones.contratar', $postulacion), ['fin_contrato' => today()->subDay()->toDateString()])
            ->assertSessionHas('warning', 'La fecha de fin de contrato no puede ser anterior a hoy.');

        $this->assertSame(Postulacion::ESTADO_EVALUADO, $postulacion->fresh()->estado);
    }

    public function test_index_lists_active_and_released_hires_and_filters_them(): void
    {
        $requerimiento = $this->crearRequerimiento(['titulo' => 'Analista de datos']);
        $this->crearPostulacion($requerimiento, Postulacion::ESTADO_CONTRATADO, 'Ana', 'Activa', ['fin_contrato' => today()->addDays(5)]);
        $this->crearPostulacion($requerimiento, Postulacion::ESTADO_CONTRATADO, 'Iván', 'Indefinido');
        $this->crearPostulacion($requerimiento, Postulacion::ESTADO_LIBERADO, 'Luz', 'Liberada', [
            'liberado_at' => today(),
            'motivo_liberacion' => 'renuncia',
            'observacion_liberacion' => 'Se mudó de ciudad',
        ]);

        $this->get(route('contrataciones.index'))
            ->assertOk()
            ->assertSee('Ana Activa')
            ->assertSee('Iván Indefinido')
            ->assertSee('Termina en 5 días')
            ->assertDontSee('Luz Liberada')
            ->assertSee('Activos (2)')
            ->assertSee('Liberados (1)');

        $this->get(route('contrataciones.index', ['fin' => 'proximo']))
            ->assertSee('Ana Activa')
            ->assertDontSee('Iván Indefinido');

        $this->get(route('contrataciones.index', ['q' => 'iván']))
            ->assertSee('Iván Indefinido')
            ->assertDontSee('Ana Activa');

        $this->get(route('contrataciones.index', ['vista' => 'liberados']))
            ->assertOk()
            ->assertSee('Luz Liberada')
            ->assertSee('Renuncia')
            ->assertSee('Se mudó de ciudad')
            ->assertDontSee('Ana Activa');
    }

    public function test_releasing_requires_a_reason_and_a_non_future_date(): void
    {
        $postulacion = $this->crearPostulacion($this->crearRequerimiento(), Postulacion::ESTADO_CONTRATADO);

        $this->post(route('contrataciones.liberar', $postulacion), [
            'fecha' => today()->addDay()->toDateString(),
        ])->assertSessionHasErrorsIn('liberacion', [
            'motivo' => 'Selecciona el motivo de la liberación.',
            'fecha' => 'La fecha de liberación no puede ser futura.',
        ]);

        $this->assertSame(Postulacion::ESTADO_CONTRATADO, $postulacion->fresh()->estado);
    }

    public function test_releasing_frees_the_vacancy_and_is_audited(): void
    {
        $requerimiento = $this->crearRequerimiento(['cantidad_vacantes' => 1, 'estado' => 'firmado']);
        $postulacion = $this->crearPostulacion($requerimiento, Postulacion::ESTADO_CONTRATADO, 'Pedro', 'Saliente');

        $this->post(route('contrataciones.liberar', $postulacion), [
            'motivo' => 'fin_contrato',
            'fecha' => today()->toDateString(),
            'observacion' => 'Cumplió el periodo',
        ])->assertRedirect()->assertSessionHas('success');

        $postulacion->refresh();
        $this->assertSame(Postulacion::ESTADO_LIBERADO, $postulacion->estado);
        $this->assertSame('fin_contrato', $postulacion->motivo_liberacion);
        $this->assertSame('Cumplió el periodo', $postulacion->observacion_liberacion);
        $this->assertSame(today()->toDateString(), $postulacion->liberado_at->toDateString());
        $this->assertSame(0, $requerimiento->postulacionesContratadas()->count());
        $this->assertTrue(Auditoria::query()->where('accion', 'postulacion.liberacion')->exists());

        // A released application is history: it cannot be released again nor change stage.
        $this->post(route('contrataciones.liberar', $postulacion), ['motivo' => 'otro', 'fecha' => today()->toDateString()])
            ->assertSessionHas('error');
        $this->post(route('postulaciones.cambiarEstado', $postulacion))->assertSessionHas('error');
        $this->assertSame(Postulacion::ESTADO_LIBERADO, $postulacion->fresh()->estado);

        // The vacancy can be filled again.
        $nueva = $this->crearPostulacion($requerimiento, Postulacion::ESTADO_EVALUADO, 'Nueva', 'Candidata');
        $this->post(route('postulaciones.contratar', $nueva))->assertSessionHas('success');
        $this->assertSame('completo', $requerimiento->fresh()->estado);
    }

    public function test_reopen_option_returns_a_completed_requirement_to_signed(): void
    {
        $requerimiento = $this->crearRequerimiento(['cantidad_vacantes' => 1, 'estado' => 'completo', 'completado_at' => now()]);
        $postulacion = $this->crearPostulacion($requerimiento, Postulacion::ESTADO_CONTRATADO);

        $this->post(route('contrataciones.liberar', $postulacion), [
            'motivo' => 'no_renovacion',
            'fecha' => today()->toDateString(),
            'reabrir_vacante' => '1',
        ])->assertSessionHas('success');

        $requerimiento->refresh();
        $this->assertSame('firmado', $requerimiento->estado);
        $this->assertNull($requerimiento->completado_at);
    }

    public function test_releasing_the_last_hire_because_the_requirement_ended_finalizes_it(): void
    {
        $requerimiento = $this->crearRequerimiento(['cantidad_vacantes' => 1, 'estado' => 'completo', 'completado_at' => now()]);
        $postulacion = $this->crearPostulacion($requerimiento, Postulacion::ESTADO_CONTRATADO);

        // "Reopen" is ignored when the requirement itself ended.
        $this->post(route('contrataciones.liberar', $postulacion), [
            'motivo' => 'requerimiento_finalizado',
            'fecha' => today()->toDateString(),
            'reabrir_vacante' => '1',
        ])->assertSessionHas('success', fn (string $mensaje): bool => str_contains($mensaje, 'quedó finalizado'));

        $requerimiento->refresh();
        $this->assertSame(Requerimiento::ESTADO_FINALIZADO, $requerimiento->estado);
        $this->assertNotNull($requerimiento->finalizado_at);
        $this->assertNotNull($requerimiento->completado_at);
        $this->assertNotNull($requerimiento->avisoPipelineCerrado());
    }

    public function test_end_of_contract_finalizes_a_complete_requirement_only_when_nobody_remains(): void
    {
        $requerimiento = $this->crearRequerimiento(['cantidad_vacantes' => 2, 'estado' => 'completo', 'completado_at' => now()]);
        $primera = $this->crearPostulacion($requerimiento, Postulacion::ESTADO_CONTRATADO, 'Uno', 'Primero');
        $segunda = $this->crearPostulacion($requerimiento, Postulacion::ESTADO_CONTRATADO, 'Dos', 'Segundo');

        $this->post(route('contrataciones.liberar', $primera), ['motivo' => 'fin_contrato', 'fecha' => today()->toDateString()]);
        $this->assertSame('completo', $requerimiento->fresh()->estado);

        $this->post(route('contrataciones.liberar', $segunda), ['motivo' => 'fin_contrato', 'fecha' => today()->toDateString()]);
        $this->assertSame(Requerimiento::ESTADO_FINALIZADO, $requerimiento->fresh()->estado);
    }

    public function test_resignation_without_reopen_keeps_the_requirement_complete(): void
    {
        $requerimiento = $this->crearRequerimiento(['cantidad_vacantes' => 1, 'estado' => 'completo', 'completado_at' => now()]);
        $postulacion = $this->crearPostulacion($requerimiento, Postulacion::ESTADO_CONTRATADO);

        $this->post(route('contrataciones.liberar', $postulacion), ['motivo' => 'renuncia', 'fecha' => today()->toDateString()]);

        $this->assertSame('completo', $requerimiento->fresh()->estado);
    }

    public function test_end_of_contract_in_a_signed_requirement_keeps_it_recruiting(): void
    {
        $requerimiento = $this->crearRequerimiento(['cantidad_vacantes' => 2, 'estado' => 'firmado']);
        $postulacion = $this->crearPostulacion($requerimiento, Postulacion::ESTADO_CONTRATADO);

        $this->post(route('contrataciones.liberar', $postulacion), ['motivo' => 'fin_contrato', 'fecha' => today()->toDateString()]);

        $this->assertSame('firmado', $requerimiento->fresh()->estado);
    }

    public function test_release_modal_does_not_preselect_reopening(): void
    {
        $requerimiento = $this->crearRequerimiento(['cantidad_vacantes' => 1, 'estado' => 'completo', 'completado_at' => now()]);
        $this->crearPostulacion($requerimiento, Postulacion::ESTADO_CONTRATADO);

        $html = $this->get(route('contrataciones.index'))->assertOk()->getContent();

        $this->assertStringContainsString('reabrir: false', $html);
        $this->assertStringContainsString('data-aviso-finaliza', $html);
        $this->assertStringContainsString('Reabrir la vacante para un reemplazo', $html);
    }

    public function test_admin_can_finalize_a_requirement_and_release_its_hires(): void
    {
        $requerimiento = $this->crearRequerimiento(['cantidad_vacantes' => 2, 'estado' => 'firmado']);
        $postulacion = $this->crearPostulacion($requerimiento, Postulacion::ESTADO_CONTRATADO, 'Fina', 'Lizada');
        $evaluada = $this->crearPostulacion($requerimiento, Postulacion::ESTADO_EVALUADO, 'Eva', 'Luada');

        // Recruiters see the pipeline but cannot finalize.
        $this->get(route('postulaciones.show', $requerimiento))->assertDontSee('data-finalizar-requerimiento', false);
        $this->post(route('postulaciones.finalizar', $requerimiento), ['liberar_contratados' => '1'])->assertForbidden();

        $this->actingAs(User::factory()->admin()->create());
        $this->get(route('postulaciones.show', $requerimiento))->assertSee('data-finalizar-requerimiento', false);

        $this->post(route('postulaciones.finalizar', $requerimiento), ['liberar_contratados' => '1'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(Requerimiento::ESTADO_FINALIZADO, $requerimiento->fresh()->estado);
        $postulacion->refresh();
        $this->assertSame(Postulacion::ESTADO_LIBERADO, $postulacion->estado);
        $this->assertSame('requerimiento_finalizado', $postulacion->motivo_liberacion);
        $this->assertSame(Postulacion::ESTADO_EVALUADO, $evaluada->fresh()->estado);
        $this->assertTrue(Auditoria::query()->where('accion', 'requerimiento.finalizacion')->exists());

        // The pipeline is closed and the requirement shows as finalized.
        $this->post(route('postulaciones.contratar', $evaluada))->assertSessionHas('warning');
        $this->get(route('postulaciones.show', $requerimiento))
            ->assertSee('Finalizado')
            ->assertDontSee('data-finalizar-requerimiento', false);
        $this->get(route('postulaciones.index', ['estado' => 'finalizado']))->assertSee($requerimiento->titulo);

        // It cannot be finalized twice.
        $this->post(route('postulaciones.finalizar', $requerimiento))->assertSessionHas('warning');
    }

    public function test_finalizing_without_releasing_keeps_the_hires_active(): void
    {
        $requerimiento = $this->crearRequerimiento(['estado' => 'completo', 'completado_at' => now()]);
        $postulacion = $this->crearPostulacion($requerimiento, Postulacion::ESTADO_CONTRATADO);

        $this->actingAs(User::factory()->admin()->create());
        $this->post(route('postulaciones.finalizar', $requerimiento))->assertSessionHas('success');

        $this->assertSame(Requerimiento::ESTADO_FINALIZADO, $requerimiento->fresh()->estado);
        $this->assertSame(Postulacion::ESTADO_CONTRATADO, $postulacion->fresh()->estado);
    }

    public function test_the_closing_act_stays_downloadable_after_finalizing(): void
    {
        Storage::fake('local');
        $requerimiento = $this->crearRequerimiento(['cantidad_vacantes' => 1, 'estado' => 'completo', 'completado_at' => now()]);
        $this->crearPostulacion($requerimiento, Postulacion::ESTADO_CONTRATADO, 'Acta', 'Conservada');

        $this->actingAs(User::factory()->admin()->create());
        $this->post(route('postulaciones.acta', $requerimiento), ['password' => 'password', 'origen' => 'acta'])->assertOk();
        $acta = ActaContratacion::query()->firstOrFail();

        $this->post(route('postulaciones.finalizar', $requerimiento), ['liberar_contratados' => '1'])->assertSessionHas('success');

        // Even if the PDF is missing, it is rebuilt from the act's copy (the hire is now released).
        Storage::disk('local')->delete($acta->ruta_documento);
        $this->post(route('postulaciones.acta', $requerimiento), ['password' => 'password', 'origen' => 'acta'])
            ->assertOk()
            ->assertDownload('acta_requerimiento_'.$requerimiento->id.'.pdf');

        $this->assertSame(1, ActaContratacion::query()->count());
        $this->get(route('postulaciones.verificarActa', ['hash' => $acta->hash]))->assertSee('Acta Conservada');
    }

    public function test_pending_requirements_cannot_be_finalized(): void
    {
        $requerimiento = $this->crearRequerimiento(['estado' => 'pendiente']);

        $this->actingAs(User::factory()->admin()->create());
        $this->post(route('postulaciones.finalizar', $requerimiento))->assertSessionHas('warning');

        $this->assertSame('pendiente', $requerimiento->fresh()->estado);
    }

    public function test_disable_option_deactivates_the_employee(): void
    {
        $postulacion = $this->crearPostulacion($this->crearRequerimiento(), Postulacion::ESTADO_CONTRATADO, 'Dina', 'Renunciante');
        $empleado = Empleado::query()->where('fk_persona', $postulacion->fk_persona)->firstOrFail();

        $this->post(route('contrataciones.liberar', $postulacion), [
            'motivo' => 'renuncia',
            'fecha' => today()->toDateString(),
            'deshabilitar_empleado' => '1',
        ])->assertSessionHas('success');

        $this->assertFalse($empleado->fresh()->activo);
    }

    public function test_the_verified_closing_act_does_not_change_after_a_release(): void
    {
        $requerimiento = $this->crearRequerimiento(['cantidad_vacantes' => 1, 'estado' => 'completo', 'completado_at' => now()]);
        $postulacion = $this->crearPostulacion($requerimiento, Postulacion::ESTADO_CONTRATADO, 'Carla', 'Certificada');
        $acta = ActaContratacion::create([
            'fk_requerimiento' => $requerimiento->id,
            'fk_user' => auth()->id(),
            'hash' => str_repeat('a', 64),
            'contratados' => [['postulacion_id' => $postulacion->id, 'nombre' => 'Carla Certificada', 'correo' => 'carla@example.com', 'origen' => 'Interno']],
        ]);

        $this->post(route('contrataciones.liberar', $postulacion), ['motivo' => 'fin_contrato', 'fecha' => today()->toDateString()]);

        $this->get(route('postulaciones.verificarActa', ['hash' => $acta->hash]))
            ->assertOk()
            ->assertSee('Acta Oficial Verificada')
            ->assertSee('Carla Certificada');
    }

    public function test_released_employee_is_no_longer_gray_in_other_requirements(): void
    {
        $anterior = $this->crearRequerimiento(['titulo' => 'Proyecto terminado']);
        $actual = $this->crearRequerimiento(['titulo' => 'Proyecto nuevo']);
        $postulacion = $this->crearPostulacion($anterior, Postulacion::ESTADO_CONTRATADO, 'Gabo', 'Disponible');

        $this->get(route('postulaciones.show', $actual))->assertSee('data-contratado-otro title', false);

        $this->post(route('contrataciones.liberar', $postulacion), ['motivo' => 'requerimiento_finalizado', 'fecha' => today()->toDateString()]);

        $this->get(route('postulaciones.show', $actual))
            ->assertSee('Gabo Disponible')
            ->assertDontSee('data-contratado-otro title', false);

        // In its own requirement the released application stays as muted history.
        $this->get(route('postulaciones.show', $anterior))
            ->assertSee('data-liberado', false)
            ->assertSee('Liberado · Requerimiento finalizado');
    }

    public function test_contract_end_can_be_edited_or_cleared(): void
    {
        $postulacion = $this->crearPostulacion($this->crearRequerimiento(), Postulacion::ESTADO_CONTRATADO);
        $fin = today()->addMonth()->toDateString();

        $this->patch(route('contrataciones.actualizarFin', $postulacion), ['fin_contrato' => $fin])->assertSessionHas('success');
        $this->assertSame($fin, $postulacion->fresh()->fin_contrato->toDateString());

        $this->patch(route('contrataciones.actualizarFin', $postulacion), ['fin_contrato' => today()->subDay()->toDateString()])
            ->assertSessionHasErrorsIn('finContrato', ['fin_contrato']);

        $this->patch(route('contrataciones.actualizarFin', $postulacion), ['fin_contrato' => ''])->assertSessionHas('success');
        $this->assertNull($postulacion->fresh()->fin_contrato);
    }

    public function test_dashboard_warns_about_ending_and_overdue_contracts(): void
    {
        $requerimiento = $this->crearRequerimiento();
        $this->crearPostulacion($requerimiento, Postulacion::ESTADO_CONTRATADO, 'Pronto', 'Termina', ['fin_contrato' => today()->addDays(10)]);
        $this->crearPostulacion($requerimiento, Postulacion::ESTADO_CONTRATADO, 'Ya', 'Venció', ['fin_contrato' => today()->subDays(2)]);
        $this->crearPostulacion($requerimiento, Postulacion::ESTADO_CONTRATADO, 'Lejos', 'Aún', ['fin_contrato' => today()->addDays(60)]);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('1 contrato termina en los próximos 15 días.')
            ->assertSee('1 contrato ya pasó su fecha de fin y sigue activo.');
    }

    public function test_only_pipeline_managers_can_use_the_module(): void
    {
        $postulacion = $this->crearPostulacion($this->crearRequerimiento(), Postulacion::ESTADO_CONTRATADO);

        $this->actingAs(User::factory()->create(['rol' => 'consulta']));

        $this->get(route('contrataciones.index'))->assertForbidden();
        $this->post(route('contrataciones.liberar', $postulacion), ['motivo' => 'otro', 'fecha' => today()->toDateString()])->assertForbidden();
        $this->patch(route('contrataciones.actualizarFin', $postulacion), ['fin_contrato' => null])->assertForbidden();
        $this->assertSame(Postulacion::ESTADO_CONTRATADO, $postulacion->fresh()->estado);

        $this->actingAs(User::factory()->admin()->create());
        $this->get(route('contrataciones.index'))->assertOk();
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function crearRequerimiento(array $overrides = []): Requerimiento
    {
        return Requerimiento::create(array_merge([
            'titulo' => 'Desarrollador Backend',
            'fecha_limite' => now()->addMonth()->toDateString(),
            'fk_empleado' => $this->reclutador->id,
            'detalles' => ['habilidades_tecnicas' => ['PHP'], 'habilidades_blandas' => []],
            'estado' => 'firmado',
            'cantidad_vacantes' => 3,
            'fk_departamento' => $this->departamento->id,
            'fk_modalidad' => $this->modalidad->id,
        ], $overrides));
    }

    private function crearEmpleado(string $nombres, string $apellidos): Empleado
    {
        $persona = Persona::create([
            'nombres' => $nombres,
            'apellidos' => $apellidos,
            'celular' => '999999999',
            'correo' => mb_strtolower($nombres).'@example.com',
            'habilidades' => ['tecnicas' => ['PHP'], 'blandas' => []],
        ]);

        return Empleado::create(['fk_persona' => $persona->id, 'fk_rol' => $this->rol->id, 'activo' => true]);
    }

    /**
     * Internal application (person + active employee) in the given state.
     *
     * @param  array<string, mixed>  $atributos
     */
    private function crearPostulacion(
        Requerimiento $requerimiento,
        string $estado,
        string $nombres = 'Candidato',
        string $apellidos = 'Interno',
        array $atributos = [],
    ): Postulacion {
        $empleado = $this->crearEmpleado($nombres, $apellidos);

        return Postulacion::create(array_merge([
            'fk_persona' => $empleado->fk_persona,
            'fk_requerimiento' => $requerimiento->id,
            'fk_origen' => OrigenCandidato::idPorNombre(OrigenCandidato::INTERNO),
            'estado' => $estado,
            'contratado_at' => in_array($estado, [Postulacion::ESTADO_CONTRATADO, Postulacion::ESTADO_LIBERADO], true) ? now() : null,
        ], $atributos));
    }
}
