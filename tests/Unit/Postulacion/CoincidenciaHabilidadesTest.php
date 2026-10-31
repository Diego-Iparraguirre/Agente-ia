<?php

namespace Tests\Unit\Postulacion;

use App\Services\Postulacion\CoincidenciaHabilidades;
use PHPUnit\Framework\TestCase;

class CoincidenciaHabilidadesTest extends TestCase
{
    public function test_it_calculates_the_match_ignoring_case_and_spaces(): void
    {
        $resultado = (new CoincidenciaHabilidades)->calcular(['PHP', 'Laravel', 'MySQL'], [' php ', 'laravel', 'Docker']);

        $this->assertSame(['PHP', 'Laravel'], $resultado['coincidencias']);
        $this->assertSame(67, $resultado['porcentaje']);
    }

    public function test_it_returns_zero_without_required_skills(): void
    {
        $this->assertSame(0, (new CoincidenciaHabilidades)->calcular([], ['PHP'])['porcentaje']);
    }

    public function test_it_checks_a_single_skill(): void
    {
        $coincidencia = new CoincidenciaHabilidades;

        $this->assertTrue($coincidencia->coincide('laravel ', ['PHP', 'Laravel']));
        $this->assertFalse($coincidencia->coincide('Vue', ['PHP', 'Laravel']));
    }
}
