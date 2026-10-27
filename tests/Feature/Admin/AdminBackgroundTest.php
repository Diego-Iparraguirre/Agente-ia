<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminBackgroundTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_pages_use_a_white_workspace_background(): void
    {
        $user = User::factory()->create();

        $urls = [
            route('dashboard'),
            route('requerimientos.index'),
            route('empleados.index'),
            route('profile.edit'),
        ];

        foreach ($urls as $url) {
            $response = $this->actingAs($user)->get($url);

            $response->assertOk();
            $response->assertDontSee('bg-[#fcfbf9]', false);
            $response->assertSee('bg-white', false);
        }
    }
}
