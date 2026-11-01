<?php

namespace Tests\Unit\Postulacion;

use App\Models\CandidatoExterno;
use App\Models\Persona;
use App\Models\Postulacion;
use Tests\TestCase;

class PostulanteTest extends TestCase
{
    public function test_postulante_prefers_the_person_and_falls_back_to_the_candidate(): void
    {
        $persona = new Persona(['nombres' => 'Ana', 'apellidos' => 'Interna']);
        $candidato = new CandidatoExterno(['nombres' => 'Carla', 'apellidos' => 'Externa', 'habilidades' => ['tecnicas' => [' PHP ', 'PHP']]]);

        $externa = (new Postulacion)->setRelation('persona', null)->setRelation('candidato', $candidato);
        $contratada = (new Postulacion)->setRelation('persona', $persona)->setRelation('candidato', $candidato);

        $this->assertSame($candidato, $externa->postulante());
        $this->assertSame('Carla Externa', $externa->postulante()->nombre_completo);
        $this->assertSame(['PHP'], $candidato->habilidadesTecnicas());
        $this->assertSame($persona, $contratada->postulante());
    }

    public function test_candidate_only_fills_missing_data(): void
    {
        $candidato = new CandidatoExterno(['nombres' => 'desconocido', 'correo' => 'carla@example.com']);

        $candidato->completarCon(['nombres' => 'Carla', 'correo' => 'otro@example.com', 'celular' => '987654321']);

        $this->assertSame('Carla', $candidato->nombres);
        $this->assertSame('carla@example.com', $candidato->correo);
        $this->assertSame('987654321', $candidato->celular);
    }
}
