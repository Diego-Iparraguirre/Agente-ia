<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Seed the two plans offered by the system.
     */
    public function up(): void
    {
        foreach ($this->planes() as $plan) {
            DB::table('plan')->updateOrInsert(
                ['nombre_plan' => $plan['nombre_plan']],
                ['precio' => $plan['precio'], 'permite_agentes' => $plan['permite_agentes']]
            );
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach ($this->planes() as $plan) {
            $id = DB::table('plan')->where('nombre_plan', $plan['nombre_plan'])->value('id');

            if ($id !== null && ! DB::table('suscripcion')->where('fk_plan', $id)->exists()) {
                DB::table('plan')->where('id', $id)->delete();
            }
        }
    }

    /**
     * @return list<array{nombre_plan: string, precio: string, permite_agentes: bool}>
     */
    private function planes(): array
    {
        return [
            ['nombre_plan' => 'Gratuito', 'precio' => '0.00', 'permite_agentes' => false],
            ['nombre_plan' => 'Premium', 'precio' => '49.90', 'permite_agentes' => true],
        ];
    }
};
