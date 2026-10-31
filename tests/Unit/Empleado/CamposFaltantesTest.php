<?php

namespace Tests\Unit\Empleado;

use App\Models\Persona;
use PHPUnit\Framework\TestCase;

class CamposFaltantesTest extends TestCase
{
    public function test_complete_person_has_no_missing_fields(): void
    {
        $persona = new Persona([
            'nombres' => 'Ana',
            'apellidos' => 'Pérez',
            'celular' => '987654321',
            'correo' => 'ana@example.com',
            'habilidades' => ['tecnicas' => ['PHP'], 'blandas' => ['Liderazgo']],
        ]);

        $this->assertSame([], $persona->camposFaltantes());
        $this->assertTrue($persona->estaCompleta());
    }

    public function test_missing_unknown_and_invalid_values_are_reported(): void
    {
        $persona = new Persona([
            'nombres' => 'desconocido',
            'apellidos' => ' ',
            'celular' => '+51987654321',
            'correo' => null,
            'habilidades' => ['tecnicas' => [], 'blandas' => ['Comunicación']],
        ]);

        $this->assertSame(['Nombres', 'Apellidos', 'Celular (9 dígitos)', 'Correo', 'Habilidades técnicas'], $persona->camposFaltantes());
        $this->assertFalse($persona->estaCompleta());
    }
}
