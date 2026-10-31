<?php

namespace Database\Seeders;

use App\Models\OrigenCandidato;
use Illuminate\Database\Seeder;

class OrigenCandidatoSeeder extends Seeder
{
    /**
     * Seed the candidate origins used by the recruitment pipeline.
     */
    public function run(): void
    {
        foreach (['Interno', 'CV', 'LinkedIn'] as $nombre) {
            OrigenCandidato::query()->firstOrCreate(['nombre_origen' => $nombre]);
        }
    }
}
