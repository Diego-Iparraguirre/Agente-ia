<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PanelLoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'app.sitio_venta' => true,
            'services.ventas.administradores' => ['dt@dinamite.test'],
        ]);
    }

    public function test_panel_login_page_returns_ok(): void
    {
        $this->get(route('panel.login'))->assertOk();
    }

    public function test_authenticated_dt_user_is_redirected_to_dashboard(): void
    {
        $dt = User::factory()->admin()->create(['email' => 'dt@dinamite.test']);

        $this->actingAs($dt)->get(route('panel.login'))->assertRedirect(route('panel.dashboard'));
    }

    public function test_dt_user_can_authenticate_via_panel(): void
    {
        $dt = User::factory()->admin()->create(['email' => 'dt@dinamite.test']);

        $this->post(route('panel.login.store'), [
            'email' => 'dt@dinamite.test',
            'password' => 'password',
        ])->assertRedirect(route('panel.dashboard'));

        $this->assertAuthenticatedAs($dt);
    }

    public function test_wrong_password_is_rejected(): void
    {
        User::factory()->admin()->create(['email' => 'dt@dinamite.test']);

        $this->post(route('panel.login.store'), [
            'email' => 'dt@dinamite.test',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_non_dt_user_cannot_authenticate_via_panel(): void
    {
        User::factory()->admin()->create(['email' => 'empresa@otra.pe']);

        $this->post(route('panel.login.store'), [
            'email' => 'empresa@otra.pe',
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_panel_logout_redirects_to_panel_login(): void
    {
        $dt = User::factory()->admin()->create(['email' => 'dt@dinamite.test']);

        $this->actingAs($dt)
            ->post(route('panel.logout'))
            ->assertRedirect(route('panel.login'));

        $this->assertGuest();
    }

    public function test_guest_is_redirected_to_panel_login_from_dashboard(): void
    {
        $this->get(route('panel.dashboard'))->assertRedirect(route('panel.login'));
    }

    public function test_regular_user_cannot_access_panel_dashboard(): void
    {
        $empresa = User::factory()->admin()->create(['email' => 'admin@empresa.pe']);

        $this->actingAs($empresa)->get(route('panel.dashboard'))->assertForbidden();
    }

    public function test_panel_is_unavailable_outside_sales_site(): void
    {
        config(['app.sitio_venta' => false]);

        $this->get(route('panel.login'))->assertNotFound();
    }
}
