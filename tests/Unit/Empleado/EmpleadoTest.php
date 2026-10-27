<?php

namespace Tests\Unit\Empleado;

use App\Models\Empleado;
use Tests\TestCase;

class EmpleadoTest extends TestCase
{
    public function test_nuevo_empleado_es_activo_por_defecto(): void
    {
        $empleado = new Empleado;

        $this->assertTrue($empleado->activo);
    }

    public function test_el_valor_de_activo_puede_sobrescribirse(): void
    {
        $empleado = new Empleado(['activo' => false]);

        $this->assertFalse($empleado->activo);
    }
}
