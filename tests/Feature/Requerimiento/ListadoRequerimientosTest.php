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
        // Main buttons on one row aligned to the left, signing below them.
        $this->assertStringContainsString('flex flex-col items-start gap-2', $html);
        $this->assertStringContainsString('flex flex-nowrap items-center justify-start gap-2', $html);
        $this->assertStringNotContainsString('justify-end gap-2"', $html);
        $this->assertLessThan(strpos($html, 'Aprobar y firmar'), strrpos($html, '>Eliminar<') ?: strpos($html, 'Eliminar'));
    }

    public function test_listing_can_be_searched_and_filtered(): void
    {
        $rol = Rol::forceCreate(['id' => Rol::RECLUTADOR, 'nombre_rol' => 'Reclutador']);
        $tecnologia = Departamento::create(['nombre_departamento' => 'Tecnología']);
        $finanzas = Departamento::create(['nombre_departamento' => 'Finanzas']);
        $modalidad = Modalidad::create(['nombre_modalidad' => 'Remoto']);

        $reclutador = function (string $nombres, string $apellidos) use ($rol): Empleado {
            $persona = Persona::create(['nombres' => $nombres, 'apellidos' => $apellidos, 'celular' => '999999999']);

            return Empleado::create(['fk_persona' => $persona->id, 'fk_rol' => $rol->id, 'activo' => true]);
        };

        $rosa = $reclutador('Rosa', 'Quispe');
        $mario = $reclutador('Mario', 'Torres');

        $crear = fn (string $titulo, Empleado $empleado, Departamento $departamento, string $estado, ?string $fecha) => Requerimiento::create([
            'titulo' => $titulo,
            'fk_empleado' => $empleado->id,
            'detalles' => ['habilidades_tecnicas' => [], 'habilidades_blandas' => []],
            'estado' => $estado,
            'cantidad_vacantes' => 1,
            'fk_departamento' => $departamento->id,
            'fk_modalidad' => $modalidad->id,
            'fecha_limite' => $fecha,
        ]);

        $crear('Desarrollador Backend', $rosa, $tecnologia, 'firmado', '2026-12-10');
        $crear('Analista Contable', $mario, $finanzas, 'pendiente', '2027-01-20');
        $crear('Desarrollador Frontend', $mario, $tecnologia, 'pendiente', null);

        $this->actingAs(User::factory()->admin()->create());

        // Search by title.
        $this->get(route('requerimientos.index', ['q' => 'desarrollador']))
            ->assertSee('Desarrollador Backend')->assertSee('Desarrollador Frontend')->assertDontSee('Analista Contable')
            ->assertSee('Limpiar filtros');

        // Search by recruiter name, alone or combined with the title.
        $this->get(route('requerimientos.index', ['q' => 'Mario Torres']))
            ->assertSee('Analista Contable')->assertSee('Desarrollador Frontend')->assertDontSee('Desarrollador Backend');
        $this->get(route('requerimientos.index', ['q' => 'frontend torres']))
            ->assertSee('Desarrollador Frontend')->assertDontSee('Analista Contable')->assertDontSee('Desarrollador Backend');

        // State, department and deadline filters (cumulative).
        $this->get(route('requerimientos.index', ['estado' => 'pendiente']))
            ->assertSee('Analista Contable')->assertSee('Desarrollador Frontend')->assertDontSee('Desarrollador Backend');
        $this->get(route('requerimientos.index', ['estado' => 'pendiente', 'departamento' => $tecnologia->id]))
            ->assertSee('Desarrollador Frontend')->assertDontSee('Analista Contable');
        $this->get(route('requerimientos.index', ['desde' => '2026-12-01', 'hasta' => '2026-12-31']))
            ->assertSee('Desarrollador Backend')->assertDontSee('Analista Contable')->assertDontSee('Desarrollador Frontend');

        // Dynamic filters: no "Buscar" button, the listing zones are replaceable.
        $this->get(route('requerimientos.index'))
            ->assertSee('x-data="filtrosDinamicos"', false)
            ->assertSee('data-dinamico="resultados"', false)
            ->assertDontSee('>Buscar</button>', false);

        // No results and invalid values.
        $this->get(route('requerimientos.index', ['q' => 'inexistente']))
            ->assertSee('Sin resultados para la búsqueda');
        $this->get(route('requerimientos.index', ['estado' => 'otro', 'desde' => 'ayer']))
            ->assertOk()->assertSee('Analista Contable')->assertDontSee('Limpiar filtros');
    }
}
