<?php

namespace Tests\Feature\Plan;

use App\Models\Comprobante;
use App\Models\Empresa;
use App\Models\Pago;
use App\Models\Plan;
use App\Models\Suscripcion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class ComprobanteTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Plan $mensual;

    private Plan $anual;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $this->admin = User::factory()->admin()->create();
        $this->mensual = Plan::query()->porNombre(Plan::SUPERIOR_MENSUAL)->firstOrFail();
        $this->anual = Plan::query()->porNombre(Plan::SUPERIOR_ANUAL)->firstOrFail();
    }

    public function test_paying_with_ruc_issues_an_invoice_with_igv_breakdown(): void
    {
        $this->pagar($this->mensual, $this->receptorRuc())
            ->assertSessionHas('success', fn (string $mensaje): bool => str_contains($mensaje, 'Factura F001-00000001 emitida.'));

        $comprobante = Comprobante::query()->sole();

        $this->assertSame(Comprobante::FACTURA, $comprobante->tipo);
        $this->assertSame('F001-00000001', $comprobante->numero());
        $this->assertSame('Factura electrónica', $comprobante->tipoEtiqueta());
        $this->assertSame(['42.29', '7.61', '49.90'], [$comprobante->op_gravada, $comprobante->igv, $comprobante->total]);
        $this->assertSame('Suscripción Plan Superior Mensual - Acceso Agentes IA', $comprobante->descripcion);
        $this->assertSame('20601234567', $comprobante->emisor_ruc);
        $this->assertSame('Dinamite Team S.A.C.', $comprobante->emisor_razon_social);
        $this->assertSame('20512345678', $comprobante->receptor_numero_documento);
        $this->assertSame(64, strlen($comprobante->hash));
        Storage::disk('local')->assertExists($comprobante->ruta_documento);
        $this->assertSame(hash_file('sha256', Storage::disk('local')->path($comprobante->ruta_documento)), $comprobante->hash_archivo);

        $this->assertDatabaseHas('auditoria', ['accion' => 'plan.pago', 'fk_user' => $this->admin->id, 'descripcion' => 'Pagó S/ 49.90 por Superior Mensual (Yape) · Factura F001-00000001']);

        // The checkout data also became the company profile.
        $this->assertSame('Empresa Cliente S.A.C.', Empresa::actual()->razon_social);

        $this->get(route('planes.comprobante', Pago::query()->sole()))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertDownload('factura_F001-00000001.pdf');

        $this->get(route('planes.index'))
            ->assertSee('F001-00000001')
            ->assertSee('Descargar');
    }

    public function test_paying_with_dni_issues_a_sales_receipt_and_series_are_independent(): void
    {
        $this->pagar($this->mensual, $this->receptorDni());
        $this->pagar($this->anual, $this->receptorRuc());
        $this->pagar($this->anual, $this->receptorDni());

        $this->assertSame(
            ['B001-00000001', 'F001-00000001', 'B001-00000002'],
            Comprobante::query()->orderBy('id')->get()->map->numero()->all()
        );

        $boleta = Comprobante::query()->where('serie', 'B001')->orderBy('id')->firstOrFail();
        $this->assertSame('Boleta de venta electrónica', $boleta->tipoEtiqueta());
        $this->assertSame('DNI', $boleta->receptor_tipo_documento);

        $anual = Comprobante::query()->where('serie', 'F001')->sole();
        $this->assertSame(['456.69', '82.21', '538.90'], [$anual->op_gravada, $anual->igv, $anual->total]);
        $this->assertSame('Suscripción Plan Superior Anual - Acceso Agentes IA', $anual->descripcion);
    }

    public function test_issued_receipt_keeps_the_receiver_data_after_the_profile_changes(): void
    {
        $this->pagar($this->mensual, $this->receptorRuc());

        $this->put(route('configuracion.empresa.update'), [...$this->receptorRuc(), 'razon_social' => 'Nuevo Nombre S.A.C.'])
            ->assertSessionHas('success');

        $this->assertSame('Empresa Cliente S.A.C.', Comprobante::query()->sole()->receptor_razon_social);
        $this->assertSame('Nuevo Nombre S.A.C.', Empresa::actual()->razon_social);

        // Regenerating a missing PDF keeps the same receipt and number.
        $comprobante = Comprobante::query()->sole();
        Storage::disk('local')->delete($comprobante->ruta_documento);

        $this->get(route('planes.comprobante', $comprobante->fk_pago))->assertOk()->assertDownload('factura_F001-00000001.pdf');
        $this->assertSame(1, Comprobante::count());
    }

    public function test_older_payments_get_their_receipt_on_first_download(): void
    {
        $pago = $this->pagoAnterior();

        $this->actingAs($this->admin)->get(route('planes.index'))->assertSee('Emitir y descargar');

        // Without company profile the admin is sent to Configuración.
        $this->get(route('planes.comprobante', $pago))
            ->assertRedirect(route('configuracion.index'))
            ->assertSessionHas('warning', 'Completa los datos de la empresa en Configuración para emitir el comprobante.');

        Empresa::guardarPerfil($this->receptorDni());

        $this->get(route('planes.comprobante', $pago))->assertOk()->assertDownload('boleta_B001-00000001.pdf');
        $this->get(route('planes.comprobante', $pago))->assertOk();

        $this->assertSame(1, Comprobante::count());
    }

    public function test_only_admins_can_download_receipts(): void
    {
        $pago = $this->pagoAnterior();
        Empresa::guardarPerfil($this->receptorRuc());

        $this->actingAs(User::factory()->reclutador()->create())
            ->get(route('planes.comprobante', $pago))
            ->assertForbidden();

        $this->assertSame(0, Comprobante::count());
    }

    public function test_billing_document_is_validated_and_checkout_is_prefilled(): void
    {
        $this->actingAs($this->admin)->get(route('planes.pago', $this->mensual))
            ->assertOk()
            ->assertSee('Datos de facturación')
            ->assertSee('Se guardarán como datos de la empresa en Configuración.');

        $this->from(route('planes.pago', $this->mensual));

        $this->pagar($this->mensual, [...$this->receptorRuc(), 'numero_documento' => '12345678901'])
            ->assertSessionHasErrors(['numero_documento' => 'El RUC debe tener 11 dígitos y empezar con 10, 15, 17 o 20.']);
        $this->pagar($this->mensual, [...$this->receptorDni(), 'numero_documento' => '1234'])
            ->assertSessionHasErrors(['numero_documento' => 'El DNI debe tener 8 dígitos.']);
        $this->pagar($this->mensual, ['tipo_documento' => 'RUC'])
            ->assertSessionHasErrors(['numero_documento', 'razon_social', 'direccion', 'correo']);

        $this->assertSame(0, Pago::count());

        Empresa::guardarPerfil($this->receptorRuc());

        $this->get(route('planes.pago', $this->mensual))
            ->assertSee('Precargados desde Configuración')
            ->assertSee('value="20512345678"', false)
            ->assertSee('value="Empresa Cliente S.A.C."', false);
    }

    /**
     * @param  array<string, string>  $receptor
     */
    public function test_receipts_can_be_verified_by_code_and_by_their_pdf_file(): void
    {
        $this->pagar($this->mensual, $this->receptorRuc());
        $comprobante = Comprobante::query()->sole();
        auth()->logout();

        $this->get(route('inicio.verificar', ['codigo' => $comprobante->hash]))
            ->assertRedirect(route('planes.verificarComprobante', ['hash' => $comprobante->hash]));

        $this->get(route('planes.verificarComprobante', ['hash' => $comprobante->hash]))
            ->assertOk()
            ->assertSee('Comprobante Verificado')
            ->assertSee('F001-00000001')
            ->assertSee('Empresa Cliente S.A.C.')
            ->assertSee('S/ 49.90')
            ->assertDontSee('Archivo íntegro');

        $this->get(route('planes.verificarComprobante', ['hash' => hash('sha256', 'otro')]))
            ->assertOk()
            ->assertSee('Comprobante no auténtico o no registrado');

        $pdf = UploadedFile::fake()->createWithContent('factura.pdf', Storage::disk('local')->get($comprobante->ruta_documento));

        $this->post(route('inicio.verificarArchivo'), ['archivo' => $pdf])
            ->assertRedirect(route('planes.verificarComprobante', ['hash' => $comprobante->hash]))
            ->assertSessionHas('archivo_verificado', true);

        $this->followingRedirects()
            ->post(route('inicio.verificarArchivo'), ['archivo' => UploadedFile::fake()->createWithContent('factura.pdf', Storage::disk('local')->get($comprobante->ruta_documento))])
            ->assertSee('Archivo íntegro');
    }

    private function pagar(Plan $plan, array $receptor): TestResponse
    {
        return $this->actingAs($this->admin)->post(route('planes.pago.confirmar', $plan), [
            ...$receptor,
            'metodo' => 'yape',
            'celular' => '987654321',
            'codigo_operacion' => '123456',
        ]);
    }

    private function pagoAnterior(): Pago
    {
        $suscripcion = Suscripcion::create([
            'fk_user' => $this->admin->id,
            'fk_plan' => $this->mensual->id,
            'estado' => true,
            'vence_at' => now()->addDays(30),
        ]);

        return Pago::create([
            'fk_suscripcion' => $suscripcion->id,
            'monto' => '49.90',
            'metodo' => 'yape',
            'transaccion_id' => 'SIM-ANTERIOR01',
            'estado' => true,
        ]);
    }

    /**
     * @return array<string, string>
     */
    private function receptorRuc(): array
    {
        return [
            'tipo_documento' => 'RUC',
            'numero_documento' => '20512345678',
            'razon_social' => 'Empresa Cliente S.A.C.',
            'direccion' => 'Av. Luzuriaga 123, Huaraz',
            'correo' => 'facturacion@cliente.pe',
        ];
    }

    /**
     * @return array<string, string>
     */
    private function receptorDni(): array
    {
        return [
            'tipo_documento' => 'DNI',
            'numero_documento' => '45678912',
            'razon_social' => 'Diego Iparraguirre',
            'direccion' => 'Jr. San Martín 456, Huaraz',
            'correo' => 'diego@correo.pe',
        ];
    }
}
