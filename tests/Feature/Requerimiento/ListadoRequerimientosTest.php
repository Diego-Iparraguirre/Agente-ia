<?php

namespace Tests\Feature\Requerimiento;

use App\Models\Departamento;
use App\Models\Empleado;
use App\Models\Modalidad;
use App\Models\Persona;
use App\Models\Requerimiento;
use App\Models\Rol;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ListadoRequerimientosTest extends TestCase
{
    use RefreshDatabase;

    public function test_listing_shows_a_state_column_and_only_buttons_in_actions(): void
    {
        $rol = Rol::forceCreate(['id' => Rol::RECLUTADOR, 'nombre_rol' => 'Reclutador']);
        $persona = Persona::create(['nombres' => 'Ana', 'apellidos' => 'Pérez', 'celular' => '999999999']);
        $empleado = Empleado::create(['fk_persona' => $persona->id, 'fk_rol' => $rol->id, 'activo' => true]);

        $base = [
            'fk_empleado' => $empleado->id,
            'detalles' => ['habilidades_tecnicas' => [], 'habilidades_blandas' => []],
            'cantidad_vacantes' => 1,
            'fk_departamento' => Departamento::create(['nombre_departamento' => 'Tecnología'])->id,
            'fk_modalidad' => Modalidad::create(['nombre_modalidad' => 'Remoto'])->id,
        ];

        Requerimiento::create([...$base, 'titulo' => 'Puesto Firmado', 'estado' => 'firmado']);
        Requerimiento::create([...$base, 'titulo' => 'Puesto Pendiente', 'estado' => 'pendiente']);

        $html = $this->actingAs(User::factory()->admin()->create())
            ->get(route('requerimientos.index'))
            ->assertOk()
            ->assertDontSee('Estado de firma')
            ->assertSee('Eliminar')
            ->getContent();

        $this->assertMatchesRegularExpression('/<th[^>]*>\s*Estado\s*<\/th>/', $html);
        $this->assertStringNotContainsString('>Aprobado<', preg_replace('/\s+/', '', $html));
        $this->assertStringContainsString('flex flex-nowrap items-center justify-end gap-2', $html);
        $this->assertStringNotContainsString('flex flex-wrap items-center justify-end gap-2', $html);
    }
}
