<?php

namespace Tests\Feature\Configuracion;

use App\Models\Auditoria;
use App\Models\Departamento;
use App\Models\Empleado;
use App\Models\Modalidad;
use App\Models\Persona;
use App\Models\Requerimiento;
use App\Models\Rol;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogosTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->actingAs($this->admin);
    }

    public function test_admin_adds_renames_and_deletes_items(): void
    {
        $this->get(route('configuracion.catalogos.index'))
            ->assertOk()
            ->assertSee('Departamentos')
            ->assertSee('Modalidades')
            ->assertSee('Roles de empleado');

        $this->post(route('configuracion.catalogos.store', 'departamentos'), ['nombre' => '  Finanzas   y  Contabilidad '])
            ->assertRedirect(route('configuracion.catalogos.index', 'departamentos'))
            ->assertSessionHas('success');

        $departamento = Departamento::query()->sole();
        $this->assertSame('Finanzas y Contabilidad', $departamento->nombre_departamento);

        $this->patch(route('configuracion.catalogos.update', ['departamentos', $departamento->id]), ['nombre' => 'Finanzas'])
            ->assertSessionHas('success');
        $this->assertSame('Finanzas', $departamento->fresh()->nombre_departamento);

        $this->delete(route('configuracion.catalogos.destroy', ['departamentos', $departamento->id]))
            ->assertSessionHas('success');
        $this->assertDatabaseCount('departamento', 0);

        $this->assertSame(3, Auditoria::query()->where('accion', 'configuracion.catalogo')->count());
    }

    public function test_names_are_required_and_unique_case_insensitively(): void
    {
        Modalidad::create(['nombre_modalidad' => 'Remoto']);

        $this->post(route('configuracion.catalogos.store', 'modalidades'), ['nombre' => 'remoto'])
            ->assertSessionHasErrorsIn('catalogo', ['nombre' => 'Ya existe un registro con ese nombre.']);
        $this->post(route('configuracion.catalogos.store', 'modalidades'), ['nombre' => '   '])
            ->assertSessionHasErrorsIn('catalogo', ['nombre' => 'Escribe un nombre.']);

        $this->assertDatabaseCount('modalidad', 1);
    }

    public function test_items_in_use_and_system_roles_cannot_be_deleted(): void
    {
        $reclutador = Rol::forceCreate(['id' => Rol::RECLUTADOR, 'nombre_rol' => 'Reclutador']);
        $colaborador = Rol::create(['nombre_rol' => Rol::COLABORADOR]);
        $analista = Rol::create(['nombre_rol' => 'Analista']);

        $persona = Persona::create(['nombres' => 'Ana', 'apellidos' => 'Pérez', 'celular' => '987654321']);
        $empleado = Empleado::create(['fk_persona' => $persona->id, 'fk_rol' => $analista->id]);
        $departamento = Departamento::create(['nombre_departamento' => 'Tecnología']);
        Requerimiento::create([
            'titulo' => 'Backend', 'fk_empleado' => $empleado->id, 'estado' => 'pendiente', 'cantidad_vacantes' => 1,
            'fk_departamento' => $departamento->id, 'fk_modalidad' => Modalidad::create(['nombre_modalidad' => 'Remoto'])->id,
        ]);

        $this->get(route('configuracion.catalogos.index', 'roles'))
            ->assertSee('Del sistema')
            ->assertSee('En uso por 1 empleado(s)');

        $this->delete(route('configuracion.catalogos.destroy', ['roles', $analista->id]))
            ->assertSessionHas('warning', '«Analista» está en uso por 1 empleado(s) y no se puede eliminar.');
        $this->delete(route('configuracion.catalogos.destroy', ['departamentos', $departamento->id]))
            ->assertSessionHas('warning');

        foreach ([$reclutador, $colaborador] as $rol) {
            $this->delete(route('configuracion.catalogos.destroy', ['roles', $rol->id]))->assertSessionHas('warning');
            $this->patch(route('configuracion.catalogos.update', ['roles', $rol->id]), ['nombre' => 'Otro'])->assertSessionHas('warning');
        }

        $this->assertDatabaseCount('rol', 3);
        $this->assertSame('Reclutador', $reclutador->fresh()->nombre_rol);
        $this->assertDatabaseHas('departamento', ['id' => $departamento->id]);
    }

    public function test_recruiters_cannot_manage_catalogs(): void
    {
        $this->actingAs(User::factory()->reclutador()->create());

        $this->get(route('configuracion.catalogos.index'))->assertForbidden();
        $this->post(route('configuracion.catalogos.store', 'departamentos'), ['nombre' => 'X'])->assertForbidden();
        $this->get('/configuracion/catalogos/inexistente')->assertNotFound();
    }
}
