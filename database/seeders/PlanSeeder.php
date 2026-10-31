<?php

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    /**
     * Seed the Free and Premium plans.
     */
    public function run(): void
    {
        Plan::query()->updateOrCreate(
            ['nombre_plan' => Plan::GRATUITO],
            ['precio' => '0.00', 'permite_agentes' => false]
        );

        Plan::query()->updateOrCreate(
            ['nombre_plan' => Plan::PREMIUM],
            ['precio' => '49.90', 'permite_agentes' => true]
        );
    }
}
