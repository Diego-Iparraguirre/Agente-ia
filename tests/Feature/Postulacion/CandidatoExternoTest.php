<?php

namespace Tests\Feature\Postulacion;

use App\Models\ActaContratacion;
use App\Models\CandidatoExterno;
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
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\ConPlanSuperior;
use Tests\TestCase;

class CandidatoExternoTest extends TestCase
{
    use ConPlanSuperior;
    use RefreshDatabase;

    private Rol $colaborador;

    private Empleado $reclutador;

    private Departamento $departamento;

    private Modalidad $modalidad;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Http::preventStrayRequests();

        $this->actingAs(User::factory()->reclutador()->create());
        $this->activarPlanSuperior();

        Rol::forceCreate(['id' => Rol::RECLUTADOR, 'nombre_rol' => 'Reclutador']);
        $this->colaborador = Rol::forceCreate(['id' => 3, 'nombre_rol' => Rol::COLABORADOR]);
        $this->departamento = Departamento::create(['nombre_departamento' => 'Tecnología']);
        $this->modalidad = Modalidad::create(['nombre_modalidad' => 'Remoto']);

        $persona = Persona::create(['nombres' => 'Rosa', 'apellidos' => 'Reclutadora', 'celular' => '999999999']);
        $this->reclutador = Empleado::create(['fk_persona' => $persona->id, 'fk_rol' => Rol::RECLUTADOR]);

        config([
            'services.n8n.postulaciones_cv_webhook_url' => 'https://n8n.test/webhook/cv',
            'services.n8n.postulaciones_linkedin_webhook_url' => 'https://n8n.test/webhook/linkedin',
        ]);
    }

    public function test_cv_and_linkedin_candidates_do_not_create_people(): void
    {
        $requerimiento = $this->crearRequerimiento();
        $personasAntes = Persona::count();

        Http::fake([
            'n8n.test/webhook/cv' => Http::response(['nombres' => 'María', 'apellidos' => 'López', 'correo' => 'maria@example.com', 'celular' => '+51 987 654 321', 'habilidades_tecnicas' => ['PHP']]),
            'n8n.test/webhook/linkedin' => Http::response(['candidatos' => [
                ['nombre' => 'Lucía Vega Ramos', 'linkedin_url' => 'https://pe.linkedin.com/in/lucia'],
            ]]),
        ]);

        $this->post(route('postulaciones.cv.store', $requerimiento), [
            'cv' => UploadedFile::fake()->create('cv.pdf', 100, 'application/pdf'),
        ])->assertSessionHas('success');

        $this->post(route('postulaciones.linkedin.escanear', $requerimiento))->assertSessionHas('success');

        $this->assertSame($personasAntes, Persona::count());
        $this->assertSame(2, CandidatoExterno::count());

        $cv = CandidatoExterno::query()->where('correo', 'maria@example.com')->firstOrFail();
        $this->assertNotNull($cv->cv_ruta);
        $this->assertSame(['PHP'], $cv->habilidadesTecnicas());
        $this->assertSame('987654321', $cv->celular);

        $linkedin = CandidatoExterno::query()->where('enlace_linkedin', 'https://pe.linkedin.com/in/lucia')->firstOrFail();
        $this->assertSame('Lucía Vega Ramos', $linkedin->nombre_completo);

        $this->assertSame(0, Postulacion::query()->whereNotNull('fk_persona')->count());
        $this->assertSame(2, Postulacion::query()->whereNotNull('fk_candidato')->count());
    }

    public function test_external_candidates_are_reused_across_requirements(): void
    {
        $primero = $this->crearRequerimiento('Desarrollador Backend');
        $segundo = $this->crearRequerimiento('Desarrollador PHP');

        Http::fake(['n8n.test/webhook/cv' => Http::sequence()
            ->push(['nombres' => 'María', 'apellidos' => 'López', 'correo' => 'Maria@Example.com'])
            ->push(['nombres' => 'María', 'apellidos' => 'López', 'correo' => 'maria@example.com', 'celular' => '987654321'])
            ->push(['nombres' => 'María', 'apellidos' => 'López', 'correo' => 'maria@example.com']),
        ]);

        foreach ([$primero, $segundo] as $requerimiento) {
            $this->post(route('postulaciones.cv.store', $requerimiento), [
                'cv' => UploadedFile::fake()->create('cv.pdf', 100, 'application/pdf'),
            ])->assertSessionHas('success', 'Currículum cargado y candidato registrado correctamente.');
        }

        $candidato = CandidatoExterno::query()->sole();
        $this->assertSame('987654321', $candidato->celular, 'Missing data is completed by later CVs.');
        $this->assertSame(2, $candidato->postulaciones()->count());

        // Sending the CV again to the same requirement updates the application instead of duplicating it.
        $this->post(route('postulaciones.cv.store', $primero), [
            'cv' => UploadedFile::fake()->create('cv-nuevo.pdf', 100, 'application/pdf'),
        ])->assertSessionHas('success', 'El candidato ya postulaba a este requerimiento: se actualizó su currículum.');

        $this->assertSame(2, Postulacion::count());
    }

    public function test_hiring_an_external_candidate_requires_a_role_and_creates_an_active_employee(): void
    {
        $requerimiento = $this->crearRequerimiento();
        $postulacion = $this->crearPostulacionExterna($requerimiento, Postulacion::ESTADO_EVALUADO);

        $this->get(route('postulaciones.show', $requerimiento))
            ->assertOk()
            ->assertSee('Rol del nuevo empleado')
            ->assertSee('se registrará como empleado activo');

        $this->from(route('postulaciones.show', $requerimiento))
            ->post(route('postulaciones.contratar', $postulacion))
            ->assertRedirect(route('postulaciones.show', $requerimiento))
            ->assertSessionHas('warning', 'Selecciona el rol del nuevo empleado para contratar al candidato externo.');

        $this->assertSame(Postulacion::ESTADO_EVALUADO, $postulacion->fresh()->estado);
        $this->assertSame(1, Persona::count());

        $this->post(route('postulaciones.contratar', $postulacion), ['fk_rol' => $this->colaborador->id])
            ->assertSessionHas('success', fn (string $mensaje): bool => str_contains($mensaje, 'registrado como empleado activo'));

        $postulacion->refresh();
        $candidato = $postulacion->candidato;
        $empleado = Empleado::query()->where('fk_persona', $postulacion->fk_persona)->firstOrFail();

        $this->assertSame(Postulacion::ESTADO_CONTRATADO, $postulacion->estado);
        $this->assertTrue($empleado->activo);
        $this->assertSame($this->colaborador->id, $empleado->fk_rol);
        $this->assertSame('Carla', $empleado->persona->nombres);
        $this->assertSame(['Laravel', 'Docker'], $empleado->persona->habilidadesTecnicas());
        $this->assertSame($postulacion->fk_persona, $candidato->fk_persona_contratada);
        $this->assertNotNull($candidato->contratado_at);
        $this->assertSame('completo', $requerimiento->fresh()->estado);
        $this->assertDatabaseHas('auditoria', ['accion' => 'postulacion.contratacion', 'descripcion' => 'Contrató a Carla Externa para «Desarrollador Backend» y lo registró como empleado']);

        // Shown once, in its origin tab (CV), not duplicated among internal candidates.
        $html = $this->get(route('postulaciones.show', $requerimiento))->assertOk()->getContent();
        $this->assertSame(1, substr_count($html, 'data-contratado'));

        // The employee directory now lists the hired candidate.
        $this->get(route('empleados.index'))->assertSee('Carla Externa');

        // The candidate profile redirects to the employee profile.
        $this->get(route('postulaciones.candidato.show', $candidato))
            ->assertRedirect(route('empleados.persona.show', $postulacion->fk_persona));
    }

    public function test_closing_act_and_public_verification_show_hired_external_candidates(): void
    {
        $requerimiento = $this->crearRequerimiento();
        $postulacion = $this->crearPostulacionExterna($requerimiento, Postulacion::ESTADO_EVALUADO);

        $this->post(route('postulaciones.contratar', $postulacion), ['fk_rol' => $this->colaborador->id]);

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('postulaciones.acta', $requerimiento), ['password' => 'password'])
            ->assertOk();

        $this->assertDatabaseHas('auditoria', ['accion' => 'postulacion.acta_emitida']);

        $this->get(route('postulaciones.verificarActa', ActaContratacion::query()->firstOrFail()->hash))
            ->assertOk()
            ->assertSee('Carla Externa');
    }

    public function test_external_candidate_profile_highlights_skills(): void
    {
        $requerimiento = $this->crearRequerimiento();
        $postulacion = $this->crearPostulacionExterna($requerimiento, Postulacion::ESTADO_INICIAL);

        $this->get(route('postulaciones.candidato.show', [
            'candidato' => $postulacion->fk_candidato,
            'from' => 'postulaciones',
            'requerimiento' => $requerimiento->id,
        ]))
            ->assertOk()
            ->assertSee('Perfil del candidato')
            ->assertSee('Carla Externa')
            ->assertSee('data-habilidad-coincide', false)
            ->assertSee('data-habilidad-no-coincide', false);
    }

    public function test_data_migration_moves_candidates_and_regularizes_hired_ones(): void
    {
        $requerimiento = $this->crearRequerimiento();
        $origenCv = OrigenCandidato::idPorNombre(OrigenCandidato::CV);

        // Old state: external candidates stored as `persona` rows without employee.
        $noContratada = Persona::create(['nombres' => 'Nora', 'apellidos' => 'Pendiente', 'correo' => 'nora@example.com']);
        $contratada = Persona::create(['nombres' => 'Hugo', 'apellidos' => 'Contratado', 'habilidades' => ['tecnicas' => ['PHP']]]);

        DB::table('postulacion')->insert([
            ['fk_persona' => $noContratada->id, 'fk_requerimiento' => $requerimiento->id, 'fk_origen' => $origenCv, 'doc_solicitud' => 'curriculums/nora.pdf', 'enlace_perfil' => null, 'fec_postulacion' => now()->toDateString(), 'estado' => 'inicial', 'created_at' => now(), 'updated_at' => now()],
            ['fk_persona' => $contratada->id, 'fk_requerimiento' => $requerimiento->id, 'fk_origen' => $origenCv, 'doc_solicitud' => null, 'enlace_perfil' => 'https://pe.linkedin.com/in/hugo', 'fec_postulacion' => now()->toDateString(), 'estado' => 'contratado', 'created_at' => now(), 'updated_at' => now()],
        ]);

        (require database_path('migrations/2026_11_01_120200_move_external_candidates_out_of_persona.php'))->up();

        // Not hired: moved and removed from `persona`.
        $this->assertDatabaseMissing('persona', ['id' => $noContratada->id]);
        $nora = CandidatoExterno::query()->where('correo', 'nora@example.com')->firstOrFail();
        $this->assertSame('curriculums/nora.pdf', $nora->cv_ruta);
        $this->assertNull($nora->fk_persona_contratada);
        $this->assertDatabaseHas('postulacion', ['fk_candidato' => $nora->id, 'fk_persona' => null]);

        // Hired: kept as person, regularized as employee and linked.
        $hugo = CandidatoExterno::query()->where('enlace_linkedin', 'https://pe.linkedin.com/in/hugo')->firstOrFail();
        $this->assertSame($contratada->id, $hugo->fk_persona_contratada);
        $this->assertDatabaseHas('empleado', ['fk_persona' => $contratada->id, 'fk_rol' => $this->colaborador->id, 'activo' => true]);
        $this->assertDatabaseHas('postulacion', ['fk_candidato' => $hugo->id, 'fk_persona' => $contratada->id]);

        // Real employees are never touched.
        $this->assertDatabaseHas('persona', ['id' => $this->reclutador->fk_persona]);
    }

    private function crearRequerimiento(string $titulo = 'Desarrollador Backend'): Requerimiento
    {
        return Requerimiento::create([
            'titulo' => $titulo,
            'fk_empleado' => $this->reclutador->id,
            'detalles' => ['habilidades_tecnicas' => ['PHP', 'Laravel'], 'habilidades_blandas' => []],
            'estado' => 'firmado',
            'cantidad_vacantes' => 1,
            'fk_departamento' => $this->departamento->id,
            'fk_modalidad' => $this->modalidad->id,
        ]);
    }

    private function crearPostulacionExterna(Requerimiento $requerimiento, string $estado): Postulacion
    {
        $candidato = CandidatoExterno::create([
            'nombres' => 'Carla',
            'apellidos' => 'Externa',
            'correo' => 'carla@example.com',
            'habilidades' => ['tecnicas' => ['Laravel', 'Docker'], 'blandas' => []],
        ]);

        return Postulacion::create([
            'fk_candidato' => $candidato->id,
            'fk_requerimiento' => $requerimiento->id,
            'fk_origen' => OrigenCandidato::idPorNombre(OrigenCandidato::CV),
            'estado' => $estado,
        ]);
    }
}
