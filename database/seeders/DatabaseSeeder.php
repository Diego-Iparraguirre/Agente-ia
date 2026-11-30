<?php

namespace Database\Seeders;

use App\Models\User;
use App\Services\Demo\CuentaDemo;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Single initial administrator (password: "password"). Change its name,
        // e-mail and password after the first sign-in (Perfil).
        User::factory()->admin()->create([
            'name' => 'Administrador',
            'email' => 'admin@example.com',
        ]);

        // Vendor team account (sales site only): the only one that sees
        // Configuración › Solicitudes de contacto, through VENTAS_ADMINS in .env.
        if (config('app.sitio_venta') === true) {
            User::factory()->admin()->create([
                'name' => 'Equipo Dinamite',
                'email' => 'dinamite@example.com',
                'password' => '1234',
            ]);
        }

        $this->call(DatosBaseSeeder::class);
        $this->call(OrigenCandidatoSeeder::class);
        $this->call(PlanSeeder::class);

        // Public demo account of the landing page ("Probar aplicación").
        app(CuentaDemo::class)->usuario();
    }
}
