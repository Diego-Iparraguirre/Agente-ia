<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\VisitaPagina;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class VisitaPaginaTest extends TestCase
{
    use RefreshDatabase;

    public function test_visit_is_recorded_for_unauthenticated_visitor(): void
    {
        Config::set('app.sitio_venta', true);

        $this->get('/')->assertOk();

        $this->assertDatabaseCount('visita_paginas', 1);
    }

    public function test_visit_is_not_recorded_for_authenticated_user(): void
    {
        Config::set('app.sitio_venta', true);

        $user = User::factory()->admin()->create();

        $this->actingAs($user)->get('/')->assertOk();

        $this->assertDatabaseCount('visita_paginas', 0);
    }

    public function test_multiple_visits_from_same_ip_are_all_recorded(): void
    {
        Config::set('app.sitio_venta', true);

        $this->get('/')->assertOk();
        $this->get('/')->assertOk();
        $this->get('/')->assertOk();

        $this->assertDatabaseCount('visita_paginas', 3);
    }

    public function test_panel_visitas_page_requires_dt_user(): void
    {
        $this->get(route('panel.visitas.index'))->assertRedirect(route('panel.login'));
    }

    public function test_panel_visitas_shows_stats_to_dt_user(): void
    {
        Config::set('app.sitio_venta', true);

        $email = config('services.ventas.administradores')[0] ?? 'admin@dinamite.test';
        Config::set('services.ventas.administradores', [$email]);

        $user = User::factory()->admin()->create(['email' => $email]);

        VisitaPagina::create(['ip' => '1.2.3.4']);
        VisitaPagina::create(['ip' => '1.2.3.4']);
        VisitaPagina::create(['ip' => '5.6.7.8']);

        $this->actingAs($user)
            ->get(route('panel.visitas.index'))
            ->assertOk()
            ->assertSee('3')
            ->assertSee('Últimos 30 días');
    }
}
