<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Replace the Free plan with two paid tiers: Básico (no AI agents) and
     * Superior (the former Premium, with AI agents), each monthly and annual.
     */
    public function up(): void
    {
        // The former Premium plans become Superior, keeping their ids, subscriptions and receipts.
        DB::table('plan')->where('nombre_plan', 'Premium Mensual')->update(['nombre_plan' => 'Superior Mensual']);
        DB::table('plan')->where('nombre_plan', 'Premium Anual')->update(['nombre_plan' => 'Superior Anual']);

        foreach ($this->planes() as $plan) {
            DB::table('plan')->updateOrInsert(
                ['nombre_plan' => $plan['nombre_plan']],
                ['precio' => $plan['precio'], 'permite_agentes' => $plan['permite_agentes'], 'duracion_dias' => $plan['duracion_dias']]
            );
        }

        // Free subscriptions have no payments: drop them together with the Free plan.
        $gratuito = DB::table('plan')->where('nombre_plan', 'Gratuito')->value('id');

        if ($gratuito !== null) {
            $suscripciones = DB::table('suscripcion')->where('fk_plan', $gratuito)->pluck('id');

            if (! DB::table('pago')->whereIn('fk_suscripcion', $suscripciones)->exists()) {
                DB::table('suscripcion')->whereIn('id', $suscripciones)->delete();
                DB::table('plan')->where('id', $gratuito)->delete();
            }
        }
    }

    /**
     * Restore the Free plan and the Premium names. Básico plans are removed when unused.
     */
    public function down(): void
    {
        DB::table('plan')->updateOrInsert(
            ['nombre_plan' => 'Gratuito'],
            ['precio' => '0.00', 'permite_agentes' => false, 'duracion_dias' => null]
        );

        foreach (['Básico Mensual', 'Básico Anual'] as $nombre) {
            $id = DB::table('plan')->where('nombre_plan', $nombre)->value('id');

            if ($id !== null && ! DB::table('suscripcion')->where('fk_plan', $id)->exists()) {
                DB::table('plan')->where('id', $id)->delete();
            }
        }

        DB::table('plan')->where('nombre_plan', 'Superior Mensual')->update(['nombre_plan' => 'Premium Mensual']);
        DB::table('plan')->where('nombre_plan', 'Superior Anual')->update(['nombre_plan' => 'Premium Anual']);
    }

    /**
     * @return list<array{nombre_plan: string, precio: string, permite_agentes: bool, duracion_dias: int}>
     */
    private function planes(): array
    {
        return [
            ['nombre_plan' => 'Básico Mensual', 'precio' => '29.90', 'permite_agentes' => false, 'duracion_dias' => 30],
            ['nombre_plan' => 'Básico Anual', 'precio' => '322.90', 'permite_agentes' => false, 'duracion_dias' => 365],
            ['nombre_plan' => 'Superior Mensual', 'precio' => '49.90', 'permite_agentes' => true, 'duracion_dias' => 30],
            ['nombre_plan' => 'Superior Anual', 'precio' => '538.90', 'permite_agentes' => true, 'duracion_dias' => 365],
        ];
    }
};
