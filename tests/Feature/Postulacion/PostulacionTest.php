<?php

namespace Tests\Feature\Postulacion;

use App\Jobs\Postulacion\EscanearLinkedinJob;
use App\Models\ActaContratacion;
use App\Models\CandidatoExterno;
use App\Models\Departamento;
use App\Models\Empleado;
use App\Models\EscaneoLinkedin;
use App\Models\Modalidad;
use App\Models\OrigenCandidato;
use App\Models\Persona;
use App\Models\Postulacion;
use App\Models\Requerimiento;
use App\Models\Rol;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\ConPlanSuperior;
use Tests\TestCase;

class PostulacionTest extends TestCase
{
    use ConPlanSuperior;
    use RefreshDatabase;

    private User $user;

    private Rol $rol;

    private Departamento $departamento;

    private Modalidad $modalidad;

    private Empleado $reclutador;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');

        Http::preventStrayRequests();

        $this->user = User::factory()->reclutador()->create();
        $this->actingAs($this->user);

        // Pipeline tests exercise the AI agents (CV extraction and LinkedIn scan).
        $this->activarPlanSuperior();

        $this->rol = Rol::create(['nombre_rol' => 'Reclutador']);
        $this->departamento = Departamento::create(['nombre_departamento' => 'Tecnología']);
        $this->modalidad = Modalidad::create(['nombre_modalidad' => 'Remoto']);

        $this->reclutador = $this->crearEmpleado(
            ['nombres' => 'Rosa', 'apellidos' => 'Reclutadora'],
            ['PHP'],
            ['blandas' => ['Liderazgo']]
        );
    }

    public function test_internal_candidates_are_scored_sorted_and_exclude_inactive_employees(): void
    {
        $requerimiento = $this->crearRequerimiento([
            'detalles' => [
                'habilidades_tecnicas' => ['PHP', 'Laravel', 'MySQL'],
                'habilidades_blandas' => ['Trabajo en equipo'],
            ],
        ]);

        $this->crearEmpleado(
            ['nombres' => 'Luis', 'apellidos' => 'Gómez'],
            ['PHP'],
            ['blandas' => ['Comunicación']]
        );

        $this->crearEmpleado(
            ['nombres' => 'Ana', 'apellidos' => 'Pérez'],
            ['PHP', 'Laravel', 'MySQL'],
            ['blandas' => ['Liderazgo']]
        );

        $this->crearEmpleado(
            ['nombres' => 'Carla', 'apellidos' => 'Inactiva'],
            ['PHP', 'Laravel', 'MySQL'],
            ['blandas' => ['Liderazgo']],
            ['activo' => false]
        );

        $this->get(route('postulaciones.show', $requerimiento))
            ->assertOk()
            ->assertSeeInOrder(['Ana Pérez', 'Luis Gómez'])
            ->assertDontSee('Carla Inactiva')
            ->assertSee('100%')
            ->assertSee('33%')
            ->assertSee('Ver perfil')
            ->assertSee('/empleados/'.$this->reclutador->id, false)
            ->assertSee('from=postulaciones', false)
            ->assertSee('requerimiento='.$requerimiento->id, false);

        $this->assertSame(
            ['PHP', 'Laravel', 'MySQL'],
            $requerimiento->fresh()->habilidadesTecnicas()
        );
    }

    public function test_candidate_state_can_transition_from_initial_to_evaluated_and_back(): void
    {
        $requerimiento = $this->crearRequerimiento();
        $postulacion = $this->crearPostulacion($requerimiento, OrigenCandidato::CV, Postulacion::ESTADO_INICIAL);

        $this->post(route('postulaciones.cambiarEstado', $postulacion))
            ->assertRedirect();

        $this->assertSame(Postulacion::ESTADO_EVALUADO, $postulacion->fresh()->estado);

        $this->patch(route('postulaciones.cambiarEstado', $postulacion))
            ->assertRedirect();

        $this->assertSame(Postulacion::ESTADO_INICIAL, $postulacion->fresh()->estado);

        $this->postJson(route('postulaciones.cambiarEstado', $postulacion))
            ->assertOk()
            ->assertJsonPath('estado', Postulacion::ESTADO_EVALUADO);
    }

    public function test_hiring_respects_the_vacancy_limit_and_completes_the_requirement(): void
    {
        $requerimiento = $this->crearRequerimiento([
            'estado' => 'firmado',
            'cantidad_vacantes' => 2,
        ]);

        $primera = $this->crearPostulacion($requerimiento, OrigenCandidato::CV, Postulacion::ESTADO_EVALUADO, ['nombres' => 'Candidato']);
        $segunda = $this->crearPostulacion($requerimiento, OrigenCandidato::LINKEDIN, Postulacion::ESTADO_EVALUADO, ['nombres' => 'Candidata']);
        $tercera = $this->crearPostulacion($requerimiento, OrigenCandidato::LINKEDIN, Postulacion::ESTADO_EVALUADO, ['nombres' => 'Candidato Extra']);

        $this->post(route('postulaciones.contratar', $primera), ['fk_rol' => $this->rol->id])->assertRedirect();
        $this->assertSame(Postulacion::ESTADO_CONTRATADO, $primera->fresh()->estado);
        $this->assertSame('firmado', $requerimiento->fresh()->estado);

        $this->post(route('postulaciones.contratar', $segunda), ['fk_rol' => $this->rol->id])->assertRedirect();
        $this->assertSame(Postulacion::ESTADO_CONTRATADO, $segunda->fresh()->estado);
        $this->assertSame('completo', $requerimiento->fresh()->estado);

        $this->post(route('postulaciones.contratar', $tercera), ['fk_rol' => $this->rol->id])
            ->assertRedirect()
            ->assertSessionHas('warning', 'El requerimiento ya cubrió todas sus vacantes. El proceso de postulación está cerrado.');
        $this->assertSame(Postulacion::ESTADO_EVALUADO, $tercera->fresh()->estado);

        $this->post(route('postulaciones.cambiarEstado', $segunda))
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertSame(Postulacion::ESTADO_CONTRATADO, $segunda->fresh()->estado);

        $this->assertSame(2, Postulacion::query()
            ->where('fk_requerimiento', $requerimiento->id)
            ->where('estado', Postulacion::ESTADO_CONTRATADO)
            ->count());
    }

    public function test_closing_act_requires_the_current_password_and_generates_a_signed_pdf(): void
    {
        $requerimiento = $this->crearRequerimiento([
            'estado' => 'completo',
            'cantidad_vacantes' => 1,
        ]);

        $contratado = $this->crearPostulacion(
            $requerimiento,
            OrigenCandidato::CV,
            Postulacion::ESTADO_CONTRATADO,
            ['nombres' => 'Candidato', 'apellidos' => 'Contratado']
        );

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        $this->from(route('postulaciones.show', $requerimiento))
            ->post(route('postulaciones.acta', $requerimiento), [
                'password' => 'contraseña-incorrecta',
                'origen' => 'acta',
            ])
            ->assertRedirect(route('postulaciones.show', $requerimiento))
            ->assertSessionHasErrors([
                'password' => 'Contraseña incorrecta',
            ]);

        $this->assertDatabaseCount('acta_contratacion', 0);

        $respuesta = $this->from(route('postulaciones.show', $requerimiento))
            ->post(route('postulaciones.acta', $requerimiento), [
                'password' => 'password',
                'origen' => 'acta',
            ]);

        $respuesta->assertOk();
        $respuesta->assertDownload('acta_requerimiento_'.$requerimiento->id.'.pdf');

        $acta = ActaContratacion::query()->firstOrFail();

        $this->assertSame($requerimiento->id, $acta->fk_requerimiento);
        $this->assertSame($admin->id, $acta->fk_user);
        $this->assertSame(64, strlen($acta->hash));
        $this->assertNotNull($acta->hash_archivo);
        $this->assertSame('actas/acta_'.$requerimiento->id.'_'.$acta->id.'.pdf', $acta->ruta_documento);
        Storage::disk('local')->assertExists($acta->ruta_documento);
        Storage::disk('public')->assertMissing($acta->ruta_documento);
        $this->assertSame(
            hash_file('sha256', Storage::disk('local')->path($acta->ruta_documento)),
            $acta->hash_archivo
        );

        $this->assertSame(Postulacion::ESTADO_CONTRATADO, $contratado->fresh()->estado);

        $this->get(route('postulaciones.verificarActa', ['hash' => $acta->hash]))
            ->assertOk()
            ->assertSee('Acta Oficial Verificada')
            ->assertSee($requerimiento->titulo)
            ->assertSee($acta->hash)
            ->assertSee('Candidato Contratado');

        $this->get(route('postulaciones.verificarActa', ['hash' => str_repeat('0', 64)]))
            ->assertOk()
            ->assertSee('Acta no auténtica o no registrada');
    }

    public function test_cv_upload_stores_the_file_and_creates_the_candidate_inside_a_transaction(): void
    {
        $requerimiento = $this->crearRequerimiento();

        config(['services.n8n.postulaciones_cv_webhook_url' => 'https://n8n.test/webhook/extraer-cv']);

        Http::fake([
            'n8n.test/*' => Http::response([
                'nombres' => 'María',
                'apellidos' => 'López',
                'celular' => '987654321',
                'correo' => 'maria@example.com',
                'habilidades_tecnicas' => ['PHP', 'Laravel'],
                'habilidades_blandas' => ['Comunicación'],
            ]),
        ]);

        $respuesta = $this->post(route('postulaciones.cv.store', $requerimiento), [
            'tab' => 'cv',
            'cv' => UploadedFile::fake()->create('curriculum.pdf', 200, 'application/pdf'),
        ]);

        $respuesta->assertRedirect()->assertSessionHas('success');

        $postulacion = Postulacion::query()->with(['persona', 'origen'])->firstOrFail();

        $this->assertSame(OrigenCandidato::CV, $postulacion->origen->nombre_origen);
        $this->assertSame(Postulacion::ESTADO_INICIAL, $postulacion->estado);
        $this->assertSame('María', $postulacion->postulante()->nombres);
        $this->assertSame('López', $postulacion->postulante()->apellidos);
        $this->assertSame('987654321', $postulacion->postulante()->celular);
        $this->assertSame('maria@example.com', $postulacion->postulante()->correo);
        $this->assertSame(['PHP', 'Laravel'], $postulacion->postulante()->habilidadesTecnicas());
        $this->assertSame(['Comunicación'], $postulacion->postulante()->habilidadesBlandas());
        $this->assertSame(now()->toDateString(), $postulacion->fec_postulacion->toDateString());
        Storage::disk('local')->assertExists($postulacion->doc_solicitud);
        Storage::disk('public')->assertMissing($postulacion->doc_solicitud);
    }

    public function test_cv_upload_sends_the_file_as_data_and_uses_the_n8n_extracted_payload(): void
    {
        $requerimiento = $this->crearRequerimiento();

        config(['services.n8n.postulaciones_cv_webhook_url' => 'https://n8n.test/webhook/extraer-cv']);

        Http::fake([
            'n8n.test/*' => Http::response([
                'nombres' => 'Lucía',
                'apellidos' => 'Ramírez',
                'celular' => '912345678',
                'correo' => 'lucia@example.com',
                'habilidades_tecnicas' => ['PHP', 'Laravel'],
                'habilidades_blandas' => ['Comunicación'],
            ]),
        ]);

        $this->post(route('postulaciones.cv.store', $requerimiento), [
            'cv' => UploadedFile::fake()->create('curriculum.pdf', 200, 'application/pdf'),
        ])->assertRedirect()->assertSessionHas('success');

        $postulacion = Postulacion::query()->with('persona')->firstOrFail();

        $this->assertSame('Lucía', $postulacion->postulante()->nombres);
        $this->assertSame('Ramírez', $postulacion->postulante()->apellidos);
        $this->assertSame('912345678', $postulacion->postulante()->celular);
        $this->assertSame('lucia@example.com', $postulacion->postulante()->correo);
        $this->assertSame(['PHP', 'Laravel'], $postulacion->postulante()->habilidadesTecnicas());
        $this->assertSame(['Comunicación'], $postulacion->postulante()->habilidadesBlandas());

        Http::assertSent(function (ClientRequest $request) use ($requerimiento): bool {
            if ($request->url() !== 'https://n8n.test/webhook/extraer-cv' || ! $request->isMultipart()) {
                return false;
            }

            $campos = collect($request->data());
            $archivo = $campos->firstWhere('name', 'data');
            $requerimientoId = $campos->firstWhere('name', 'requerimiento_id');

            return $request->hasFile('data')
                && str_ends_with((string) ($archivo['filename'] ?? ''), '.pdf')
                && $requerimientoId !== null
                && (string) $requerimientoId['contents'] === (string) $requerimiento->id;
        });
    }

    public function test_cv_upload_only_accepts_pdf_files(): void
    {
        $requerimiento = $this->crearRequerimiento();

        $this->from(route('postulaciones.show', $requerimiento))
            ->post(route('postulaciones.cv.store', $requerimiento), [
                'tab' => 'cv',
                'cv' => UploadedFile::fake()->create(
                    'curriculum.docx',
                    200,
                    'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
                ),
            ])
            ->assertRedirect(route('postulaciones.show', $requerimiento))
            ->assertSessionHasErrors('cv');

        $this->assertDatabaseCount('postulacion', 0);
    }

    public function test_cv_table_links_the_candidate_name_to_the_profile_with_recruitment_context(): void
    {
        $requerimiento = $this->crearRequerimiento();
        $postulacion = $this->crearPostulacion(
            $requerimiento,
            OrigenCandidato::CV,
            Postulacion::ESTADO_INICIAL,
            ['nombres' => 'María', 'apellidos' => 'López']
        );

        $this->get(route('postulaciones.show', $requerimiento))
            ->assertOk()
            ->assertSee('María López')
            ->assertDontSee('Habilidades extraídas')
            ->assertSee('Ver perfil')
            ->assertSee('/postulaciones/candidatos-externos/'.$postulacion->fk_candidato, false)
            ->assertSee('from=postulaciones', false)
            ->assertSee('requerimiento='.$requerimiento->id, false);
    }

    public function test_linkedin_scan_sends_the_profile_and_registers_the_returned_candidates(): void
    {
        $requerimiento = $this->crearRequerimiento();

        config(['services.n8n.postulaciones_linkedin_webhook_url' => 'https://n8n.test/webhook/linkedin']);

        Http::fake([
            'n8n.test/*' => Http::response([
                [
                    'nombres' => 'Pedro',
                    'apellidos' => 'Soto',
                    'correo' => 'pedro@example.com',
                    'enlace_perfil' => 'https://www.linkedin.com/in/pedro-soto',
                    'habilidades_tecnicas' => ['PHP'],
                    'habilidades_blandas' => ['Trabajo en equipo'],
                ],
            ]),
        ]);

        $this->post(route('postulaciones.linkedin.escanear', $requerimiento))
            ->assertRedirect()
            ->assertSessionHas('success');

        $postulacion = Postulacion::query()->with(['persona', 'origen'])->firstOrFail();

        $this->assertSame(OrigenCandidato::LINKEDIN, $postulacion->origen->nombre_origen);
        $this->assertSame('Pedro', $postulacion->postulante()->nombres);
        $this->assertSame('https://www.linkedin.com/in/pedro-soto', $postulacion->enlace_perfil);
        $this->assertSame(['PHP'], $postulacion->postulante()->habilidadesTecnicas());

        Http::assertSent(fn (ClientRequest $request): bool => $request->url() === 'https://n8n.test/webhook/linkedin'
            && $request['titulo'] === $requerimiento->titulo
            && $request['habilidades_tecnicas'] === ['PHP', 'Laravel']);

        $this->get(route('postulaciones.show', $requerimiento))
            ->assertOk()
            ->assertSee('Pedro Soto')
            ->assertSee('Ver perfil')
            ->assertSee('/postulaciones/candidatos-externos/'.$postulacion->fk_candidato, false)
            ->assertSee('from=postulaciones', false)
            ->assertSee('requerimiento='.$requerimiento->id, false);
    }

    public function test_cv_download_requires_authentication_and_streams_the_stored_file(): void
    {
        $requerimiento = $this->crearRequerimiento();
        $postulacion = $this->crearPostulacion($requerimiento, OrigenCandidato::CV, Postulacion::ESTADO_INICIAL);

        Storage::disk('local')->put('curriculums/cv.pdf', 'contenido');
        $postulacion->update(['doc_solicitud' => 'curriculums/cv.pdf']);

        $this->get(route('postulaciones.cv.download', $postulacion))
            ->assertOk()
            ->assertDownload('cv_'.$postulacion->id.'.pdf');

        auth()->logout();

        $this->get(route('postulaciones.cv.download', $postulacion))
            ->assertRedirect(route('login'));
    }

    public function test_cv_download_returns_not_found_when_the_file_is_missing(): void
    {
        $requerimiento = $this->crearRequerimiento();
        $postulacion = $this->crearPostulacion($requerimiento, OrigenCandidato::CV, Postulacion::ESTADO_INICIAL);

        $this->get(route('postulaciones.cv.download', $postulacion))
            ->assertNotFound();
    }

    public function test_requirements_directory_filters_by_signature_state(): void
    {
        $firmado = $this->crearRequerimiento(['titulo' => 'Puesto Firmado', 'estado' => 'firmado']);
        $completo = $this->crearRequerimiento(['titulo' => 'Puesto Completo', 'estado' => 'completo']);
        $pendiente = $this->crearRequerimiento(['titulo' => 'Puesto Pendiente', 'estado' => 'pendiente']);

        // The directory opens on signed requirements.
        $this->get(route('postulaciones.index'))
            ->assertOk()
            ->assertSee($firmado->titulo)
            ->assertDontSee($completo->titulo)
            ->assertDontSee($pendiente->titulo);

        $this->get(route('postulaciones.index', ['estado' => 'todos']))
            ->assertOk()
            ->assertSee($firmado->titulo)
            ->assertSee($completo->titulo)
            ->assertSee($pendiente->titulo);

        $this->get(route('postulaciones.index', ['estado' => 'firmado']))
            ->assertOk()
            ->assertSee($firmado->titulo)
            ->assertDontSee($completo->titulo)
            ->assertDontSee($pendiente->titulo);

        $this->get(route('postulaciones.index', ['estado' => 'completo']))
            ->assertOk()
            ->assertSee($completo->titulo)
            ->assertDontSee($firmado->titulo);
    }

    public function test_evaluated_panel_has_no_manual_refresh_button(): void
    {
        $requerimiento = $this->crearRequerimiento();
        $this->crearPostulacion($requerimiento, OrigenCandidato::CV, Postulacion::ESTADO_EVALUADO);

        $this->get(route('postulaciones.show', $requerimiento))
            ->assertOk()
            ->assertSee('Candidatos evaluados')
            ->assertDontSee('refrescarPanel', false)
            ->assertDontSee('Refrescar panel');

        $this->assertFalse(Route::has('postulaciones.evaluados'));
    }

    public function test_requirements_directory_can_be_searched_by_title(): void
    {
        $this->crearRequerimiento(['titulo' => 'Desarrollador Backend', 'estado' => 'firmado']);
        $this->crearRequerimiento(['titulo' => 'Analista de Datos', 'estado' => 'firmado']);
        $this->crearRequerimiento(['titulo' => 'Desarrollador Mobile', 'estado' => 'completo']);

        $this->get(route('postulaciones.index', ['q' => 'desarrollador']))
            ->assertOk()
            ->assertSee('Desarrollador Backend')
            ->assertDontSee('Analista de Datos')
            ->assertDontSee('Desarrollador Mobile')
            ->assertSee('data-dinamico="resultados"', false)
            ->assertSee('estado=completo&amp;q=desarrollador', false);

        $this->get(route('postulaciones.index', ['q' => 'desarrollador', 'estado' => 'todos']))
            ->assertSee('Desarrollador Backend')
            ->assertSee('Desarrollador Mobile');

        $this->get(route('postulaciones.index', ['q' => 'inexistente']))
            ->assertSee('Sin requerimientos para la búsqueda');
    }

    public function test_linkedin_scan_accepts_the_n8n_agent_variant_payload(): void
    {
        $requerimiento = $this->crearRequerimiento();

        config(['services.n8n.postulaciones_linkedin_webhook_url' => 'https://n8n.test/webhook/linkedin']);

        // Real shape returned by the n8n agent: full name in one field, linkedin_url and "null" strings.
        $candidatos = [
            ['nombre' => 'Robert Antonio Diaz Escalante', 'cargo' => 'Programador Full-Stack', 'linkedin_url' => 'https://pe.linkedin.com/in/robdi', 'habilidades_tecnicas' => ['PHP'], 'correo' => 'null', 'celular' => 'null'],
            ['nombre' => 'Alderson Luna', 'linkedin_url' => 'https://pe.linkedin.com/in/alderson-luna', 'correo' => 'N/A', 'celular' => ''],
            ['nombre' => 'Axel Jean Piero Bazan Ramos', 'linkedin_url' => 'https://pe.linkedin.com/in/axelbazanramos', 'correo' => null],
            ['nombre' => 'Christopher Huaman Gomez', 'linkedin_url' => 'https://pe.linkedin.com/in/christojhg'],
        ];

        Http::fake(['n8n.test/*' => Http::response(['candidatos' => $candidatos])]);

        $this->post(route('postulaciones.linkedin.escanear', $requerimiento))
            ->assertRedirect(route('postulaciones.show', ['requerimiento' => $requerimiento, 'tab' => 'linkedin']))
            ->assertSessionHas('success');

        // The queue runs synchronously in tests, so the scan has already finished.
        $escaneo = EscaneoLinkedin::query()->latest('id')->firstOrFail();
        $this->assertSame(EscaneoLinkedin::COMPLETADO, $escaneo->estado);
        $this->assertSame(4, $escaneo->registrados);
        $this->assertSame('4 candidato(s) de LinkedIn registrado(s) correctamente.', $escaneo->mensaje);

        $esperados = [
            'https://pe.linkedin.com/in/robdi' => ['Robert Antonio', 'Diaz Escalante'],
            'https://pe.linkedin.com/in/alderson-luna' => ['Alderson', 'Luna'],
            'https://pe.linkedin.com/in/axelbazanramos' => ['Axel Jean Piero', 'Bazan Ramos'],
            'https://pe.linkedin.com/in/christojhg' => ['Christopher', 'Huaman Gomez'],
        ];

        foreach ($esperados as $enlace => [$nombres, $apellidos]) {
            $postulacion = Postulacion::query()->with('persona')->where('enlace_perfil', $enlace)->firstOrFail();

            $this->assertSame($nombres, $postulacion->postulante()->nombres);
            $this->assertSame($apellidos, $postulacion->postulante()->apellidos);
            $this->assertNull($postulacion->postulante()->correo);
            $this->assertNull($postulacion->postulante()->celular);
        }

        // Scanning again with the same profiles does not duplicate them thanks to linkedin_url.
        $this->post(route('postulaciones.linkedin.escanear', $requerimiento))->assertRedirect();

        $this->assertSame(
            'Los perfiles encontrados ya estaban registrados en este requerimiento.',
            EscaneoLinkedin::query()->latest('id')->firstOrFail()->mensaje
        );

        $this->assertDatabaseCount('postulacion', 4);
    }

    public function test_linkedin_scan_is_queued_and_duplicates_are_blocked(): void
    {
        Queue::fake();

        $requerimiento = $this->crearRequerimiento();
        config(['services.n8n.postulaciones_linkedin_webhook_url' => 'https://n8n.test/webhook/linkedin']);

        $this->post(route('postulaciones.linkedin.escanear', $requerimiento))
            ->assertRedirect(route('postulaciones.show', ['requerimiento' => $requerimiento, 'tab' => 'linkedin']))
            ->assertSessionHas('success', 'Escaneo de LinkedIn iniciado en segundo plano. Puedes seguir trabajando; te avisaremos cuando termine.');

        $escaneo = EscaneoLinkedin::query()->firstOrFail();
        $this->assertSame(EscaneoLinkedin::EN_COLA, $escaneo->estado);
        $this->assertSame($this->user->id, $escaneo->fk_user);

        // Second and third clicks while the scan is running do not start new scans.
        foreach (range(1, 2) as $intento) {
            $this->post(route('postulaciones.linkedin.escanear', $requerimiento))
                ->assertRedirect()
                ->assertSessionHas('warning', 'Ya hay un escaneo de LinkedIn en curso para este requerimiento. Te avisaremos cuando termine.');
        }

        $this->assertDatabaseCount('escaneo_linkedin', 1);
        Queue::assertPushed(EscanearLinkedinJob::class, 1);

        // The pipeline page shows the progress panel and the disabled scanning button.
        $this->get(route('postulaciones.show', ['requerimiento' => $requerimiento, 'tab' => 'linkedin']))
            ->assertOk()
            ->assertSee('Escaneando…')
            ->assertSee('continúa en segundo plano')
            ->assertSee(str_replace('/', '\\/', route('postulaciones.linkedin.estado', $requerimiento)), false);

        $this->get(route('postulaciones.index'))
            ->assertOk()
            ->assertSee('Escaneando LinkedIn');

        $this->getJson(route('postulaciones.linkedin.estado', $requerimiento))
            ->assertOk()
            ->assertJsonPath('escaneo.estado', EscaneoLinkedin::EN_COLA)
            ->assertJsonPath('escaneo.activo', true)
            ->assertJsonMissingPath('tabla');
    }

    public function test_a_queued_linkedin_scan_can_be_stopped_and_never_runs(): void
    {
        Queue::fake();
        Http::fake();

        $requerimiento = $this->crearRequerimiento();
        config(['services.n8n.postulaciones_linkedin_webhook_url' => 'https://n8n.test/webhook/linkedin']);

        $this->post(route('postulaciones.linkedin.escanear', $requerimiento));
        $escaneo = EscaneoLinkedin::query()->firstOrFail();

        $this->get(route('postulaciones.show', $requerimiento))
            ->assertOk()
            ->assertSee('Detener escaneo');

        $this->postJson(route('postulaciones.linkedin.cancelar', $requerimiento))
            ->assertOk()
            ->assertJsonPath('escaneo.estado', EscaneoLinkedin::CANCELADO)
            ->assertJsonPath('escaneo.activo', false)
            ->assertJsonPath('mensaje', 'Escaneo de LinkedIn detenido. No se registrarán los perfiles de este escaneo.');

        // When the worker finally picks the job, it is skipped without calling n8n.
        app()->call([new EscanearLinkedinJob($escaneo), 'handle']);

        Http::assertNothingSent();
        $this->assertSame(EscaneoLinkedin::CANCELADO, $escaneo->fresh()->estado);

        // Nothing left to stop, and a new scan can be started right away.
        $this->postJson(route('postulaciones.linkedin.cancelar', $requerimiento))->assertStatus(409);

        $this->post(route('postulaciones.linkedin.escanear', $requerimiento))
            ->assertSessionHas('success');
        $this->assertDatabaseCount('escaneo_linkedin', 2);
    }

    public function test_results_of_a_scan_cancelled_while_running_are_discarded(): void
    {
        $requerimiento = $this->crearRequerimiento();
        config(['services.n8n.postulaciones_linkedin_webhook_url' => 'https://n8n.test/webhook/linkedin']);

        $escaneo = EscaneoLinkedin::create(['fk_requerimiento' => $requerimiento->id]);

        // Simulate the user pressing "Detener" while n8n is still working.
        Http::fake(function () use ($escaneo) {
            $escaneo->fresh()->finalizar(EscaneoLinkedin::CANCELADO, 'Escaneo de LinkedIn detenido.');

            return Http::response(['candidatos' => [
                ['nombre' => 'Alexandra Vegas', 'linkedin_url' => 'https://pe.linkedin.com/in/alexandravegas'],
            ]]);
        });

        app()->call([new EscanearLinkedinJob($escaneo), 'handle']);

        $this->assertSame(EscaneoLinkedin::CANCELADO, $escaneo->fresh()->estado);
        $this->assertSame('Escaneo de LinkedIn detenido.', $escaneo->fresh()->mensaje);
        $this->assertDatabaseCount('postulacion', 0);
    }

    public function test_a_job_picked_up_after_expiration_is_not_executed(): void
    {
        Http::fake();

        $requerimiento = $this->crearRequerimiento();
        config(['services.n8n.postulaciones_linkedin_webhook_url' => 'https://n8n.test/webhook/linkedin']);

        $escaneo = EscaneoLinkedin::create(['fk_requerimiento' => $requerimiento->id]);
        EscaneoLinkedin::query()->whereKey($escaneo->id)->update([
            'updated_at' => now()->subMinutes(EscaneoLinkedin::MINUTOS_EXPIRACION + 5),
        ]);

        app()->call([new EscanearLinkedinJob($escaneo->fresh()), 'handle']);

        Http::assertNothingSent();
        $this->assertSame(EscaneoLinkedin::FALLIDO, $escaneo->fresh()->estado);
        $this->assertSame('El escaneo expiró antes de iniciarse.', $escaneo->fresh()->mensaje);
    }

    public function test_expired_linkedin_scans_do_not_block_a_new_scan(): void
    {
        Queue::fake();

        $requerimiento = $this->crearRequerimiento();
        config(['services.n8n.postulaciones_linkedin_webhook_url' => 'https://n8n.test/webhook/linkedin']);

        $abandonado = EscaneoLinkedin::create(['fk_requerimiento' => $requerimiento->id, 'estado' => EscaneoLinkedin::EN_COLA]);
        EscaneoLinkedin::query()->whereKey($abandonado->id)->update([
            'updated_at' => now()->subMinutes(EscaneoLinkedin::MINUTOS_EXPIRACION + 1),
        ]);

        $this->post(route('postulaciones.linkedin.escanear', $requerimiento))
            ->assertSessionHas('success');

        $this->assertSame(EscaneoLinkedin::FALLIDO, $abandonado->fresh()->estado);
        $this->assertSame('El escaneo expiró sin completarse.', $abandonado->fresh()->mensaje);
        $this->assertDatabaseCount('escaneo_linkedin', 2);
        Queue::assertPushed(EscanearLinkedinJob::class, 1);
    }

    public function test_finished_scan_status_returns_the_refreshed_linkedin_table(): void
    {
        $requerimiento = $this->crearRequerimiento();
        config(['services.n8n.postulaciones_linkedin_webhook_url' => 'https://n8n.test/webhook/linkedin']);

        Http::fake(['n8n.test/*' => Http::response(['candidatos' => [
            ['nombre' => 'Alexandra Vegas', 'linkedin_url' => 'https://pe.linkedin.com/in/alexandravegas'],
        ]])]);

        $this->post(route('postulaciones.linkedin.escanear', $requerimiento));

        $this->getJson(route('postulaciones.linkedin.estado', $requerimiento))
            ->assertOk()
            ->assertJsonPath('escaneo.estado', EscaneoLinkedin::COMPLETADO)
            ->assertJsonPath('escaneo.activo', false)
            ->assertJsonPath('escaneo.registrados', 1)
            ->assertJsonPath('total', 1)
            ->assertJson(fn ($json) => $json
                ->where('tabla', fn (string $html): bool => str_contains($html, 'Alexandra Vegas'))
                ->etc());
    }

    public function test_linkedin_scan_failures_are_recorded_as_failed(): void
    {
        $requerimiento = $this->crearRequerimiento();
        config(['services.n8n.postulaciones_linkedin_webhook_url' => 'https://n8n.test/webhook/linkedin']);

        Http::fake(['n8n.test/*' => Http::sequence()
            ->push(['message' => 'Error del agente'], 500)
            ->push(['candidatos' => []]),
        ]);

        $this->post(route('postulaciones.linkedin.escanear', $requerimiento))->assertSessionHas('success');

        $escaneo = EscaneoLinkedin::query()->firstOrFail();
        $this->assertSame(EscaneoLinkedin::FALLIDO, $escaneo->estado);
        $this->assertSame('El escáner de LinkedIn respondió con un error (500).', $escaneo->mensaje);
        $this->assertNotNull($escaneo->finalizado_at);
        $this->assertDatabaseCount('postulacion', 0);

        // A failed scan does not block a new attempt.
        $this->post(route('postulaciones.linkedin.escanear', $requerimiento))->assertSessionHas('success');
        $this->assertSame(
            'El escáner no devolvió candidatos para el perfil solicitado.',
            EscaneoLinkedin::query()->latest('id')->firstOrFail()->mensaje
        );
    }

    public function test_pipeline_tables_share_columns_order_hired_first_and_hide_state_badges(): void
    {
        $requerimiento = $this->crearRequerimiento(['cantidad_vacantes' => 3]);

        // CV: one hired with a low match and one initial with a full match.
        $cvContratado = $this->crearPostulacion($requerimiento, OrigenCandidato::CV, Postulacion::ESTADO_CONTRATADO, [
            'nombres' => 'Carla', 'apellidos' => 'Contratada', 'correo' => 'carla@example.com',
            'habilidades' => ['tecnicas' => ['Java'], 'blandas' => []],
        ]);
        $cvContratado->update(['doc_solicitud' => 'curriculums/carla.pdf']);
        $this->crearPostulacion($requerimiento, OrigenCandidato::CV, Postulacion::ESTADO_INICIAL, [
            'nombres' => 'Iván', 'apellidos' => 'Inicial', 'correo' => 'ivan@example.com',
            'habilidades' => ['tecnicas' => ['php', 'Laravel'], 'blandas' => []],
        ]);

        // LinkedIn: skills match is shown even without soft skills.
        $linkedinEvaluado = $this->crearPostulacion($requerimiento, OrigenCandidato::LINKEDIN, Postulacion::ESTADO_EVALUADO, [
            'nombres' => 'Lucía', 'apellidos' => 'Linkedin', 'correo' => 'lucia@example.com',
            'habilidades' => ['tecnicas' => ['Laravel'], 'blandas' => []],
        ]);
        $linkedinEvaluado->update(['enlace_perfil' => 'https://pe.linkedin.com/in/lucia']);

        // Internos: a hired employee goes first even with 0% match.
        $empleadoContratado = $this->crearEmpleado(['nombres' => 'Zoe', 'apellidos' => 'Interna', 'correo' => 'zoe@example.com'], ['Go']);
        Postulacion::create([
            'fk_persona' => $empleadoContratado->fk_persona,
            'fk_requerimiento' => $requerimiento->id,
            'fk_origen' => OrigenCandidato::idPorNombre(OrigenCandidato::INTERNO),
            'estado' => Postulacion::ESTADO_CONTRATADO,
        ]);
        $this->crearEmpleado(['nombres' => 'Abel', 'apellidos' => 'Experto', 'correo' => 'abel@example.com'], ['PHP', 'Laravel']);

        $html = $this->get(route('postulaciones.show', $requerimiento))->assertOk()->getContent();

        // Hired rows are highlighted and listed first in their tables.
        $this->assertSame(2, substr_count($html, 'data-contratado'));
        $this->assertLessThan(strpos($html, 'Iván Inicial'), strpos($html, 'Carla Contratada'));
        // Internal candidates are ordered by match only: Abel (100%) before Zoe (hired here, 0%).
        $this->assertLessThan(strpos($html, 'Zoe Interna'), strpos($html, 'Abel Experto'));
        $this->assertStringContainsString('Contratado para este requerimiento', $html);

        // Same columns and match info in every tab, without the "Coincide en" detail.
        $this->assertStringNotContainsString('Coincide en', $html);
        $this->assertStringNotContainsString('En evaluación', $html);
        $this->assertStringContainsString('2 de 2 habilidades', $html);
        $this->assertStringContainsString('Ver CV', $html);
        $this->assertStringContainsString('Abrir LinkedIn', $html);
        $this->assertStringNotContainsString('>Documento<', $html);

        // The LinkedIn table (as refreshed after a scan) has no state badges next to the buttons.
        EscaneoLinkedin::create(['fk_requerimiento' => $requerimiento->id, 'estado' => EscaneoLinkedin::COMPLETADO]);
        $tabla = $this->getJson(route('postulaciones.linkedin.estado', $requerimiento))->json('tabla');

        // LinkedIn does not show the skills match column.
        $this->assertStringContainsString('Lucía Linkedin', $tabla);
        $this->assertStringNotContainsString('50%', $tabla);
        $this->assertStringNotContainsString('habilidades', $tabla);
        $this->assertStringNotContainsString('>Coincidencia<', preg_replace('/\s+/', '', $tabla));
        $this->assertStringContainsString('Degradar', $tabla);
        $this->assertStringNotContainsString('Evaluado', $tabla);
        $this->assertStringNotContainsString('Inicial', $tabla);
    }

    public function test_internal_employee_hired_for_another_requirement_is_shown_in_gray(): void
    {
        $otro = $this->crearRequerimiento(['titulo' => 'Soporte Técnico']);
        $actual = $this->crearRequerimiento(['titulo' => 'Desarrollador PHP']);

        $asignada = $this->crearEmpleado(['nombres' => 'Gina', 'apellidos' => 'Asignada', 'correo' => 'gina@example.com'], ['PHP', 'Laravel']);
        Postulacion::create([
            'fk_persona' => $asignada->fk_persona,
            'fk_requerimiento' => $otro->id,
            'fk_origen' => OrigenCandidato::idPorNombre(OrigenCandidato::INTERNO),
            'estado' => Postulacion::ESTADO_CONTRATADO,
        ]);
        $this->crearEmpleado(['nombres' => 'Beto', 'apellidos' => 'Libre', 'correo' => 'beto@example.com'], ['PHP']);

        $html = $this->get(route('postulaciones.show', $actual))->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, 'data-contratado-otro title'));
        $this->assertStringContainsString('Contratado en «Soporte Técnico»', $html);
        $this->assertStringContainsString('Reclutador · Contratado', $html);
        $this->assertStringContainsString('Contratado en otro requerimiento', $html);
        $this->assertStringNotContainsString('data-contratado title', $html);
        // Still ordered by match: Gina (100%) before Beto (50%).
        $this->assertLessThan(strpos($html, 'Beto Libre'), strpos($html, 'Gina Asignada'));
    }

    public function test_profile_opened_from_the_pipeline_highlights_matching_skills(): void
    {
        $requerimiento = $this->crearRequerimiento();
        $postulacion = $this->crearPostulacion($requerimiento, OrigenCandidato::LINKEDIN, Postulacion::ESTADO_INICIAL, [
            'habilidades' => ['tecnicas' => ['php', 'Docker', 'Vue'], 'blandas' => []],
        ]);

        $html = $this->get(route('postulaciones.candidato.show', [
            'candidato' => $postulacion->fk_candidato,
            'from' => 'postulaciones',
            'requerimiento' => $requerimiento->id,
        ]))->assertOk()->getContent();

        $this->assertStringContainsString('data-coincidencia-requerimiento', $html);
        $this->assertSame(1, substr_count($html, 'data-habilidad-coincide'));
        $this->assertSame(2, substr_count($html, 'data-habilidad-no-coincide'));
        $this->assertStringContainsString('1 de 2', $html);

        $this->get(route('postulaciones.candidato.show', $postulacion->fk_candidato))
            ->assertOk()
            ->assertDontSee('data-coincidencia-requerimiento', false)
            ->assertDontSee('data-habilidad-no-coincide', false);
    }

    public function test_legacy_cv_stored_on_the_public_disk_can_still_be_downloaded(): void
    {
        $requerimiento = $this->crearRequerimiento();
        $postulacion = $this->crearPostulacion($requerimiento, OrigenCandidato::CV, Postulacion::ESTADO_INICIAL);

        Storage::disk('public')->put('curriculums/legado.pdf', 'contenido');
        $postulacion->update(['doc_solicitud' => 'curriculums/legado.pdf']);

        $this->get(route('postulaciones.cv.download', $postulacion))
            ->assertOk()
            ->assertDownload('cv_'.$postulacion->id.'.pdf');
    }

    public function test_pipeline_actions_on_unsigned_requirements_redirect_with_a_warning(): void
    {
        $requerimiento = $this->crearRequerimiento(['estado' => 'pendiente', 'cantidad_vacantes' => 1]);
        $evaluada = $this->crearPostulacion($requerimiento, OrigenCandidato::CV, Postulacion::ESTADO_EVALUADO);
        $interno = $this->crearEmpleado(['nombres' => 'Iván', 'apellidos' => 'Interno', 'correo' => 'ivan@example.com'], ['PHP']);

        $aviso = 'El requerimiento aún no está firmado. Debe aprobarse y firmarse antes de registrar postulaciones.';
        $origen = route('postulaciones.show', $requerimiento);

        $peticiones = [
            fn () => $this->from($origen)->post(route('postulaciones.contratar', $evaluada), ['fk_rol' => $this->rol->id]),
            fn () => $this->from($origen)->post(route('postulaciones.cambiarEstado', $evaluada)),
            fn () => $this->from($origen)->post(route('postulaciones.internos.avanzar', [$requerimiento, $interno])),
            fn () => $this->from($origen)->post(route('postulaciones.cv.store', $requerimiento), [
                'cv' => UploadedFile::fake()->create('curriculum.pdf', 200, 'application/pdf'),
            ]),
            fn () => $this->from($origen)->post(route('postulaciones.linkedin.escanear', $requerimiento)),
        ];

        foreach ($peticiones as $peticion) {
            $peticion()
                ->assertRedirect()
                ->assertSessionHas('warning', $aviso);
        }

        $this->assertDatabaseCount('escaneo_linkedin', 0);

        // The warning is rendered through the institutional notification component.
        $this->get($origen)->assertOk()->assertSee($aviso);

        $this->postJson(route('postulaciones.cambiarEstado', $evaluada))
            ->assertStatus(422)
            ->assertJsonPath('message', $aviso);

        $this->assertSame(Postulacion::ESTADO_EVALUADO, $evaluada->fresh()->estado);
        $this->assertSame('pendiente', $requerimiento->fresh()->estado);
        $this->assertDatabaseCount('postulacion', 1);
        $this->assertSame([], Storage::disk('local')->allFiles('curriculums'));
    }

    public function test_pipeline_page_warns_and_disables_actions_for_unsigned_requirements(): void
    {
        $requerimiento = $this->crearRequerimiento(['estado' => 'pendiente']);
        $this->crearPostulacion($requerimiento, OrigenCandidato::CV, Postulacion::ESTADO_EVALUADO);

        $this->get(route('postulaciones.show', $requerimiento))
            ->assertOk()
            ->assertSee('El requerimiento aún no está firmado.')
            ->assertSee('Las acciones de postulación están deshabilitadas.')
            ->assertSee(route('requerimientos.show', $requerimiento), false)
            ->assertDontSee('Iniciar escaneo')
            ->assertDontSee(route('postulaciones.contratar', Postulacion::query()->first()), false);

        $firmado = $this->crearRequerimiento(['titulo' => 'Puesto Firmado', 'estado' => 'firmado']);
        $this->crearPostulacion($firmado, OrigenCandidato::CV, Postulacion::ESTADO_EVALUADO, ['correo' => 'otro@example.com']);

        $this->get(route('postulaciones.show', $firmado))
            ->assertOk()
            ->assertDontSee('Las acciones de postulación están deshabilitadas.')
            ->assertSee('Iniciar escaneo');
    }

    public function test_closing_act_modal_downloads_in_the_background_and_reports_errors_as_json(): void
    {
        $requerimiento = $this->crearRequerimiento(['estado' => 'completo', 'cantidad_vacantes' => 1]);
        $this->crearPostulacion($requerimiento, OrigenCandidato::CV, Postulacion::ESTADO_CONTRATADO);

        $this->actingAs(User::factory()->admin()->create());

        // The act modal submits in the background so it can close after the download.
        $this->get(route('postulaciones.show', $requerimiento))
            ->assertOk()
            ->assertSee('enviarDescarga($el)', false)
            ->assertSee('data-etiqueta-acta', false);

        // A wrong password returns JSON errors that stay inside the modal.
        $this->postJson(route('postulaciones.acta', $requerimiento), ['password' => 'incorrecta'])
            ->assertStatus(422)
            ->assertJsonPath('errors.password.0', 'Contraseña incorrecta');

        $this->assertDatabaseCount('acta_contratacion', 0);

        // The right password returns the PDF to download.
        $this->post(route('postulaciones.acta', $requerimiento), ['password' => 'password'], [
            'Accept' => 'application/json',
            'X-Requested-With' => 'XMLHttpRequest',
        ])
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertDownload('acta_requerimiento_'.$requerimiento->id.'.pdf');
    }

    public function test_only_admins_can_issue_the_closing_act(): void
    {
        $requerimiento = $this->crearRequerimiento(['estado' => 'completo', 'cantidad_vacantes' => 1]);
        $this->crearPostulacion($requerimiento, OrigenCandidato::CV, Postulacion::ESTADO_CONTRATADO);

        $this->post(route('postulaciones.acta', $requerimiento), ['password' => 'password'])
            ->assertForbidden();

        $this->get(route('postulaciones.show', $requerimiento))
            ->assertOk()
            ->assertSee('Solo un administrador puede emitir el acta');

        $this->assertDatabaseCount('acta_contratacion', 0);
    }

    public function test_the_closing_act_is_issued_only_once_per_requirement(): void
    {
        $requerimiento = $this->crearRequerimiento(['estado' => 'completo', 'cantidad_vacantes' => 1]);
        $this->crearPostulacion($requerimiento, OrigenCandidato::CV, Postulacion::ESTADO_CONTRATADO);

        $this->actingAs(User::factory()->admin()->create());

        $this->post(route('postulaciones.acta', $requerimiento), ['password' => 'password'])
            ->assertOk()
            ->assertDownload('acta_requerimiento_'.$requerimiento->id.'.pdf');

        $acta = ActaContratacion::query()->firstOrFail();

        $this->get(route('postulaciones.show', $requerimiento))
            ->assertOk()
            ->assertSee('Descargar acta');

        $this->post(route('postulaciones.acta', $requerimiento), ['password' => 'password'])
            ->assertOk()
            ->assertDownload('acta_requerimiento_'.$requerimiento->id.'.pdf');

        $this->assertDatabaseCount('acta_contratacion', 1);
        $this->assertSame($acta->hash, $acta->fresh()->hash);

        // If the stored PDF disappears, it is rebuilt for the same act instead of issuing a new one.
        Storage::disk('local')->delete($acta->ruta_documento);

        $this->post(route('postulaciones.acta', $requerimiento), ['password' => 'password'])
            ->assertOk();

        $this->assertDatabaseCount('acta_contratacion', 1);
        Storage::disk('local')->assertExists($acta->fresh()->ruta_documento);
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
            'detalles' => [
                'habilidades_tecnicas' => ['PHP', 'Laravel'],
                'habilidades_blandas' => ['Trabajo en equipo'],
            ],
            'estado' => 'firmado',
            'cantidad_vacantes' => 2,
            'fk_departamento' => $this->departamento->id,
            'fk_modalidad' => $this->modalidad->id,
        ], $overrides));
    }

    /**
     * @param  array<string, mixed>  $personaAtributos
     * @param  array<string, mixed>  $habilidades
     * @param  array<string, mixed>  $empleadoAtributos
     */
    private function crearEmpleado(array $personaAtributos, array $tecnicas, array $habilidades = [], array $empleadoAtributos = []): Empleado
    {
        $persona = Persona::create(array_merge([
            'nombres' => 'Persona',
            'apellidos' => 'Interna',
            'celular' => '999999999',
            'correo' => 'interna@example.com',
            'habilidades' => [
                'tecnicas' => $tecnicas,
                'blandas' => $habilidades['blandas'] ?? [],
            ],
        ], $personaAtributos));

        return Empleado::create(array_merge([
            'fk_persona' => $persona->id,
            'fk_rol' => $this->rol->id,
            'activo' => true,
        ], $empleadoAtributos));
    }

    /**
     * @param  array<string, mixed>  $personaAtributos
     */
    private function crearPostulacion(
        Requerimiento $requerimiento,
        string $origen,
        string $estado,
        array $personaAtributos = []
    ): Postulacion {
        $datos = array_merge([
            'nombres' => 'Candidato',
            'apellidos' => 'Externo',
            'celular' => '988888888',
            'correo' => 'candidato@example.com',
            'habilidades' => [
                'tecnicas' => ['PHP'],
                'blandas' => ['Comunicación'],
            ],
        ], $personaAtributos);

        // External applicants (CV / LinkedIn) are stored as candidates, internal ones as people.
        $esExterno = $origen !== OrigenCandidato::INTERNO;
        $postulante = $esExterno ? CandidatoExterno::create($datos) : Persona::create($datos);

        return Postulacion::create([
            'fk_persona' => $esExterno ? null : $postulante->id,
            'fk_candidato' => $esExterno ? $postulante->id : null,
            'fk_requerimiento' => $requerimiento->id,
            'fk_origen' => OrigenCandidato::idPorNombre($origen),
            'fec_postulacion' => now()->toDateString(),
            'estado' => $estado,
        ]);
    }
}
