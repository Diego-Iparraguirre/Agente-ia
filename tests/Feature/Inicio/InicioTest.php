<?php

namespace Tests\Feature\Inicio;

use App\Models\ActaContratacion;
use App\Models\Departamento;
use App\Models\Empleado;
use App\Models\FirmaRequerimiento;
use App\Models\Modalidad;
use App\Models\Persona;
use App\Models\Requerimiento;
use App\Models\Rol;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class InicioTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_page_shows_brand_sections_and_access_buttons(): void
    {
        config(['app.name' => 'Dinamite Team']);

        $this->get('/')
            ->assertOk()
            ->assertSee('Dinamite Team')
            ->assertSee('Del requerimiento a la contratación, en un solo lugar.')
            ->assertSee('Funciones principales')
            ->assertSee('Verificar un documento')
            ->assertSee('Planes y precios')
            ->assertSee('Plan Básico')
            ->assertSee('S/ 29.90')
            ->assertSee('Plan Superior')
            ->assertSee('S/ 49.90')
            ->assertSee('S/ 538.90')
            ->assertSee('ahorra 10%')
            ->assertDontSee('Gratuito')
            ->assertDontSee('Iniciar sesión')
            ->assertSee('Probar aplicación')
            ->assertSee(route('demo.ingresar'), false)
            ->assertSee('Contáctanos')
            ->assertSee(route('contacto.store'), false)
            ->assertSee('data-formulario-contacto', false)
            ->assertDontSee('Registrarse')
            ->assertDontSee('Crear cuenta')
            ->assertSee(route('politicas.privacidad'), false)
            ->assertDontSee('Laravel')
            ->assertDontSee('Ir al panel');
    }

    public function test_signed_in_users_see_a_link_to_the_panel(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/')
            ->assertOk()
            ->assertSee('Ir al panel')
            ->assertDontSee('data-probar-demo', false);
    }

    public function test_customer_installations_have_no_sales_page(): void
    {
        config(['app.sitio_venta' => false]);

        $this->get('/')->assertRedirect(route('login'));
        $this->post(route('demo.ingresar'))->assertNotFound();
        $this->post(route('contacto.store'), ['nombres' => 'Ana'])->assertNotFound();
        $this->get(route('login'))->assertOk()->assertDontSee('Contáctanos');

        $this->actingAs(User::factory()->create())->get('/')->assertRedirect(route('dashboard'));
    }

    public function test_the_demo_button_is_hidden_when_the_demo_is_disabled(): void
    {
        config(['demo.habilitada' => false]);

        $this->get('/')
            ->assertOk()
            ->assertDontSee('Probar aplicación')
            ->assertSee('Contáctanos');
    }

    public function test_document_codes_open_the_right_public_verification(): void
    {
        $user = User::factory()->admin()->create();
        $rol = Rol::forceCreate(['id' => Rol::RECLUTADOR, 'nombre_rol' => 'Reclutador']);
        $persona = Persona::create(['nombres' => 'Ana', 'apellidos' => 'Pérez', 'celular' => '987654321']);
        $empleado = Empleado::create(['fk_persona' => $persona->id, 'fk_rol' => $rol->id]);
        $requerimiento = Requerimiento::create([
            'titulo' => 'Backend', 'fk_empleado' => $empleado->id, 'estado' => 'firmado', 'cantidad_vacantes' => 1,
            'fk_departamento' => Departamento::create(['nombre_departamento' => 'TI'])->id,
            'fk_modalidad' => Modalidad::create(['nombre_modalidad' => 'Remoto'])->id,
        ]);

        $hashFirma = hash('sha256', 'firma');
        $hashActa = hash('sha256', 'acta');
        FirmaRequerimiento::create(['fk_requerimiento' => $requerimiento->id, 'fk_user' => $user->id, 'hash' => $hashFirma]);
        ActaContratacion::create(['fk_requerimiento' => $requerimiento->id, 'fk_user' => $user->id, 'hash' => $hashActa]);

        $this->get(route('inicio.verificar', ['codigo' => ' '.strtoupper($hashFirma).' ']))
            ->assertRedirect(route('requerimientos.verificar', ['hash' => $hashFirma]));

        $this->get(route('inicio.verificar', ['codigo' => $hashActa]))
            ->assertRedirect(route('postulaciones.verificarActa', ['hash' => $hashActa]));

        $this->get(route('inicio.verificar', ['codigo' => hash('sha256', 'otro')]))
            ->assertRedirect(url('/').'#verificar')
            ->assertSessionHasErrorsIn('verificacion', ['codigo' => 'No encontramos ningún documento firmado con ese código.']);

        $this->get(route('inicio.verificar', ['codigo' => 'abc']))
            ->assertSessionHasErrorsIn('verificacion', ['codigo']);
    }

    public function test_an_uploaded_pdf_is_matched_against_the_stored_file_hashes(): void
    {
        $user = User::factory()->admin()->create();
        $rol = Rol::forceCreate(['id' => Rol::RECLUTADOR, 'nombre_rol' => 'Reclutador']);
        $persona = Persona::create(['nombres' => 'Ana', 'apellidos' => 'Pérez', 'celular' => '987654321']);
        $empleado = Empleado::create(['fk_persona' => $persona->id, 'fk_rol' => $rol->id]);
        $requerimiento = Requerimiento::create([
            'titulo' => 'Backend', 'fk_empleado' => $empleado->id, 'estado' => 'firmado', 'cantidad_vacantes' => 1,
            'fk_departamento' => Departamento::create(['nombre_departamento' => 'TI'])->id,
            'fk_modalidad' => Modalidad::create(['nombre_modalidad' => 'Remoto'])->id,
        ]);

        $hashFirma = hash('sha256', 'firma');
        $hashActa = hash('sha256', 'acta');
        FirmaRequerimiento::create(['fk_requerimiento' => $requerimiento->id, 'fk_user' => $user->id, 'hash' => $hashFirma, 'hash_archivo' => hash('sha256', '%PDF requerimiento')]);
        ActaContratacion::create(['fk_requerimiento' => $requerimiento->id, 'fk_user' => $user->id, 'hash' => $hashActa, 'hash_archivo' => hash('sha256', '%PDF acta')]);

        $this->post(route('inicio.verificarArchivo'), ['archivo' => UploadedFile::fake()->createWithContent('req.pdf', '%PDF requerimiento')])
            ->assertRedirect(route('requerimientos.verificar', ['hash' => $hashFirma]))
            ->assertSessionHas('archivo_verificado', true);

        $this->post(route('inicio.verificarArchivo'), ['archivo' => UploadedFile::fake()->createWithContent('acta.pdf', '%PDF acta')])
            ->assertRedirect(route('postulaciones.verificarActa', ['hash' => $hashActa]))
            ->assertSessionHas('archivo_verificado', true);

        // A single changed byte no longer matches any document.
        $this->post(route('inicio.verificarArchivo'), ['archivo' => UploadedFile::fake()->createWithContent('req.pdf', '%PDF requerimientO')])
            ->assertRedirect(url('/').'#verificar')
            ->assertSessionHasErrorsIn('verificacionArchivo', ['archivo'])
            ->assertSessionMissing('archivo_verificado');

        $this->post(route('inicio.verificarArchivo'), ['archivo' => UploadedFile::fake()->create('foto.png', 10, 'image/png')])
            ->assertSessionHasErrorsIn('verificacionArchivo', ['archivo' => 'El archivo debe ser un PDF.']);

        $this->post(route('inicio.verificarArchivo'))
            ->assertSessionHasErrorsIn('verificacionArchivo', ['archivo']);
    }

    public function test_login_uses_the_split_layout_without_the_logo_image(): void
    {
        config(['app.name' => 'Dinamite Team']);

        $html = $this->get(route('login'))
            ->assertOk()
            ->assertSee('Bienvenido de nuevo')
            ->assertSee('data-panel-marca', false)
            ->assertSee('Dinamite Team')
            ->assertSee('data-ver-contrasena', false)
            ->assertSee('data-aviso-bloq-mayus', false)
            ->assertSee('Ingresando…')
            ->assertSee('Volver al inicio')
            ->getContent();

        $this->assertStringNotContainsString('images/logo.png', $html);
    }

    public function test_failed_login_message_is_in_spanish(): void
    {
        app()->setLocale('es');
        User::factory()->create(['email' => 'ana@empresa.pe']);

        $this->post(route('login'), ['email' => 'ana@empresa.pe', 'password' => 'incorrecta'])
            ->assertSessionHasErrors(['email' => 'Estas credenciales no coinciden con nuestros registros.']);
    }

    public function test_privacy_policy_keeps_the_centered_layout(): void
    {
        $this->get(route('politicas.privacidad'))
            ->assertOk()
            ->assertSee('Política de Privacidad')
            ->assertDontSee('data-panel-marca', false)
            ->assertDontSee('images/logo.png', false);
    }
}
