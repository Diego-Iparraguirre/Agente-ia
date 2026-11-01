<?php

namespace Tests\Feature\Configuracion;

use App\Models\Empresa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConfiguracionTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_registers_and_updates_the_company_profile(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('configuracion.index'))
            ->assertOk()
            ->assertSee('Datos de la empresa')
            ->assertSee('Aún no registraste los datos de la empresa.')
            ->assertSee('Dinamite Team S.A.C.')
            ->assertSee('20601234567')
            ->assertSee('Guardar datos');

        $this->put(route('configuracion.empresa.update'), [
            'tipo_documento' => 'ruc',
            'numero_documento' => '20 512 345 678',
            'razon_social' => 'Empresa Cliente S.A.C.',
            'direccion' => 'Av. Luzuriaga 123, Huaraz',
            'correo' => 'facturacion@cliente.pe',
        ])->assertRedirect(route('configuracion.index'))->assertSessionHas('success');

        $empresa = Empresa::actual();
        $this->assertSame('RUC', $empresa->tipo_documento);
        $this->assertSame('20512345678', $empresa->numero_documento);

        $this->put(route('configuracion.empresa.update'), [...$empresa->datosReceptor(), 'direccion' => 'Nueva dirección 1'])
            ->assertSessionHas('success');

        $this->assertSame(1, Empresa::count());
        $this->assertSame('Nueva dirección 1', Empresa::actual()->direccion);
    }

    public function test_recruiters_can_only_read_the_profile(): void
    {
        Empresa::guardarPerfil([
            'tipo_documento' => 'RUC', 'numero_documento' => '20512345678', 'razon_social' => 'Empresa Cliente S.A.C.',
            'direccion' => 'Av. Luzuriaga 123', 'correo' => 'facturacion@cliente.pe',
        ]);

        $reclutador = User::factory()->reclutador()->create();

        $this->actingAs($reclutador)->get(route('configuracion.index'))
            ->assertOk()
            ->assertSee('Empresa Cliente S.A.C.')
            ->assertSee('Solo un administrador puede modificar estos datos.')
            ->assertDontSee('Guardar datos');

        $this->actingAs($reclutador)->put(route('configuracion.empresa.update'), [
            'tipo_documento' => 'DNI', 'numero_documento' => '45678912', 'razon_social' => 'X', 'direccion' => 'Y', 'correo' => 'x@y.pe',
        ])->assertForbidden();

        $this->assertSame('RUC', Empresa::actual()->tipo_documento);
    }
}
