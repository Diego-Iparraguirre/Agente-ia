<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
        $response->assertSee('politica_privacidad', false);
        $response->assertSee('Política de Privacidad');
    }

    public function test_new_users_can_register(): void
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'politica_privacidad' => true,
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_registration_requires_privacy_policy_acceptance(): void
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response->assertSessionHasErrors([
            'politica_privacidad' => 'Debe aceptar las políticas de privacidad para continuar.',
        ]);
        $this->assertGuest();
    }

    public function test_privacy_policy_page_can_be_rendered_publicly(): void
    {
        $response = $this->get('/politicas-privacidad');

        $response->assertStatus(200);
        $response->assertSee('Política de Privacidad');
        $response->assertSee('Derechos ARCO');
    }
}
