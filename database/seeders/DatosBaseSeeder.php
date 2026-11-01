<?php

namespace Database\Seeders;

use App\Models\Departamento;
use App\Models\Modalidad;
use App\Models\Rol;
use Illuminate\Database\Seeder;

/**
 * Minimum master data the system needs to work after a clean install.
 * Employee roles keep fixed ids: the code relies on Reclutador being id 2
 * (Rol::RECLUTADOR) and on the "Colaborador" name (Rol::COLABORADOR).
 */
class DatosBaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([1 => 'Administrador', Rol::RECLUTADOR => 'Reclutador', 3 => Rol::COLABORADOR] as $id => $nombre) {
            Rol::query()->updateOrInsert(['id' => $id], ['nombre_rol' => $nombre]);
        }

        foreach (['Tecnología', 'Recursos Humanos'] as $nombre) {
            Departamento::query()->firstOrCreate(['nombre_departamento' => $nombre]);
        }

        foreach (['Remoto', 'Híbrido', 'Presencial'] as $nombre) {
            Modalidad::query()->firstOrCreate(['nombre_modalidad' => $nombre]);
        }
    }
}
