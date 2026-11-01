<?php

namespace Database\Seeders;

use App\Models\User;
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

        $this->call(DatosBaseSeeder::class);
        $this->call(OrigenCandidatoSeeder::class);
        $this->call(PlanSeeder::class);
    }
}
