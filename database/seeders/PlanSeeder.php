<?php

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    /**
     * Seed the Básico (no AI agents) and Superior (with AI agents) plans, monthly and annual.
     */
    public function run(): void
    {
        $planes = [
            Plan::BASICO_MENSUAL => ['precio' => '29.90', 'permite_agentes' => false, 'duracion_dias' => 30],
            Plan::BASICO_ANUAL => ['precio' => '322.90', 'permite_agentes' => false, 'duracion_dias' => 365],
            Plan::SUPERIOR_MENSUAL => ['precio' => '49.90', 'permite_agentes' => true, 'duracion_dias' => 30],
            Plan::SUPERIOR_ANUAL => ['precio' => '538.90', 'permite_agentes' => true, 'duracion_dias' => 365],
        ];

        foreach ($planes as $nombre => $datos) {
            Plan::query()->updateOrCreate(['nombre_plan' => $nombre], $datos);
        }
    }
}
