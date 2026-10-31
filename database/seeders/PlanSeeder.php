<?php

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    /**
     * Seed the Free, Premium Monthly and Premium Annual plans.
     */
    public function run(): void
    {
        Plan::query()->updateOrCreate(
            ['nombre_plan' => Plan::GRATUITO],
            ['precio' => '0.00', 'permite_agentes' => false, 'duracion_dias' => null]
        );

        Plan::query()->updateOrCreate(
            ['nombre_plan' => Plan::PREMIUM_MENSUAL],
            ['precio' => '49.90', 'permite_agentes' => true, 'duracion_dias' => 30]
        );

        Plan::query()->updateOrCreate(
            ['nombre_plan' => Plan::PREMIUM_ANUAL],
            ['precio' => '538.90', 'permite_agentes' => true, 'duracion_dias' => 365]
        );
    }
}
