<?php

namespace Tests\Feature\Configuracion;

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
use App\Services\Configuracion\RetencionDatos;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RetencionTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Empleado $reclutador;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');

        $this->admin = User::factory()->admin()->create();
        $this->actingAs($this->admin);

        $persona = Persona::create(['nombres' => 'Rosa', 'apellidos' => 'Reclutadora', 'celular' => '999999999']);
        $this->reclutador = Empleado::create(['fk_persona' => $persona->id, 'fk_rol' => Rol::create(['nombre_rol' => 'Reclutador'])->id]);
    }

    public function test_only_old_never_hired_candidates_are_purged_with_their_files(): void
    {
        $antiguo = $this->requerimiento('completo', now()->subDays(200));
        $reciente = $this->requerimiento('completo', now()->subDays(10));
        $abierto = $this->requerimiento('firmado', null);

        $eliminable = $this->candidato('Elisa', $antiguo, 'inicial', 'curriculums/elisa.pdf');
        $contratado = $this->candidato('Hugo', $antiguo, 'contratado');
        $contratado->update(['fk_persona_contratada' => Persona::create(['nombres' => 'Hugo'])->id]);
        $enReciente = $this->candidato('Rita', $reciente, 'evaluado', 'curriculums/rita.pdf');
        $enAbierto = $this->candidato('Abel', $abierto, 'inicial');
        $mixto = $this->candidato('Mixta', $antiguo, 'inicial');
        $this->postular($mixto, $abierto);

        Storage::disk('local')->put('curriculums/elisa.pdf', 'cv');
        Storage::disk('local')->put('curriculums/rita.pdf', 'cv');

        $this->get(route('configuracion.retencion.index'))
            ->assertOk()
            ->assertSee('Ley N.° 29733', false)
            ->assertSee('Requerimientos afectados');

        $this->assertSame(1, app(RetencionDatos::class)->resumen()['candidatos']);

        // Wrong password: nothing is deleted.
        $this->post(route('configuracion.retencion.depurar'), ['password' => 'incorrecta', 'origen' => 'depuracion'])
            ->assertSessionHasErrors(['password' => 'Contraseña incorrecta']);
        $this->assertDatabaseHas('candidato_externo', ['id' => $eliminable->id]);

        $this->post(route('configuracion.retencion.depurar'), ['password' => 'password'])
            ->assertSessionHas('success', 'Depuración completada: 1 candidato(s), 1 postulación(es) y 1 archivo(s) eliminados.');

        $this->assertDatabaseMissing('candidato_externo', ['id' => $eliminable->id]);
        Storage::disk('local')->assertMissing('curriculums/elisa.pdf');

        foreach ([$contratado, $enReciente, $enAbierto, $mixto] as $conservado) {
            $this->assertDatabaseHas('candidato_externo', ['id' => $conservado->id]);
        }
        Storage::disk('local')->assertExists('curriculums/rita.pdf');
        $this->assertDatabaseHas('auditoria', ['accion' => 'datos.depuracion']);

        $this->post(route('configuracion.retencion.depurar'), ['password' => 'password'])
            ->assertSessionHas('warning', 'No había candidatos para depurar con el plazo actual.');
    }

    public function test_retention_period_is_configurable_and_validated(): void
    {
        $reciente = $this->requerimiento('completo', now()->subDays(40));
        $this->candidato('Rita', $reciente, 'inicial');

        $this->assertSame(0, app(RetencionDatos::class)->resumen()['candidatos']);

        $this->put(route('configuracion.retencion.update'), ['dias' => 10])
            ->assertSessionHasErrors(['dias' => 'El plazo mínimo es de 30 días.']);

        $this->put(route('configuracion.retencion.update'), ['dias' => 30])->assertSessionHas('success');

        $this->assertSame(30, app(RetencionDatos::class)->dias());
        $this->assertSame(1, app(RetencionDatos::class)->resumen()['candidatos']);
        $this->assertDatabaseHas('auditoria', ['accion' => 'configuracion.retencion']);
    }

    public function test_completing_a_requirement_records_its_completion_date(): void
    {
        $requerimiento = $this->requerimiento('firmado', null);
        $requerimiento->update(['cantidad_vacantes' => 1]);
        $postulacion = Postulacion::create([
            'fk_persona' => $this->reclutador->fk_persona,
            'fk_requerimiento' => $requerimiento->id,
            'fk_origen' => OrigenCandidato::idPorNombre(OrigenCandidato::INTERNO),
            'estado' => Postulacion::ESTADO_EVALUADO,
        ]);

        $this->post(route('postulaciones.contratar', $postulacion))->assertSessionHas('success');

        $this->assertSame('completo', $requerimiento->fresh()->estado);
        $this->assertNotNull($requerimiento->fresh()->completado_at);
    }

    public function test_recruiters_cannot_purge(): void
    {
        $this->actingAs(User::factory()->reclutador()->create());

        $this->get(route('configuracion.retencion.index'))->assertForbidden();
        $this->post(route('configuracion.retencion.depurar'), ['password' => 'password'])->assertForbidden();
    }

    private function requerimiento(string $estado, $completadoAt): Requerimiento
    {
        return Requerimiento::create([
            'titulo' => 'Puesto '.uniqid(),
            'fk_empleado' => $this->reclutador->id,
            'estado' => $estado,
            'completado_at' => $completadoAt,
            'cantidad_vacantes' => 2,
            'fk_departamento' => Departamento::firstOrCreate(['nombre_departamento' => 'Tecnología'])->id,
            'fk_modalidad' => Modalidad::firstOrCreate(['nombre_modalidad' => 'Remoto'])->id,
        ]);
    }

    private function candidato(string $nombre, Requerimiento $requerimiento, string $estado, ?string $cv = null): CandidatoExterno
    {
        $candidato = CandidatoExterno::create(['nombres' => $nombre, 'cv_ruta' => $cv]);
        $this->postular($candidato, $requerimiento, $estado, $cv);

        return $candidato;
    }

    private function postular(CandidatoExterno $candidato, Requerimiento $requerimiento, string $estado = 'inicial', ?string $cv = null): void
    {
        Postulacion::create([
            'fk_candidato' => $candidato->id,
            'fk_requerimiento' => $requerimiento->id,
            'fk_origen' => OrigenCandidato::idPorNombre(OrigenCandidato::CV),
            'doc_solicitud' => $cv,
            'estado' => $estado,
        ]);
    }
}
