<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Replace the one-time Premium plan with Monthly (30 days) and Annual (365 days) plans.
     */
    public function up(): void
    {
        Schema::table('plan', function (Blueprint $table) {
            // null = no expiration (Free plan).
            $table->unsignedSmallInteger('duracion_dias')->nullable()->after('permite_agentes');
        });

        Schema::table('suscripcion', function (Blueprint $table) {
            $table->timestamp('vence_at')->nullable()->after('estado');
        });

        // Rename the existing Premium plan, keeping its id and foreign keys.
        DB::table('plan')->where('nombre_plan', 'Premium')->update([
            'nombre_plan' => 'Premium Mensual',
            'precio' => '49.90',
            'duracion_dias' => 30,
        ]);

        DB::table('plan')->updateOrInsert(
            ['nombre_plan' => 'Premium Mensual'],
            ['precio' => '49.90', 'permite_agentes' => true, 'duracion_dias' => 30]
        );

        DB::table('plan')->updateOrInsert(
            ['nombre_plan' => 'Premium Anual'],
            ['precio' => '538.90', 'permite_agentes' => true, 'duracion_dias' => 365]
        );

        // Active paid subscriptions created before this change get a monthly period.
        $pagos = DB::table('plan')->whereNotNull('duracion_dias')->pluck('id');

        DB::table('suscripcion')
            ->where('estado', true)
            ->whereIn('fk_plan', $pagos)
            ->whereNull('vence_at')
            ->update(['vence_at' => now()->addDays(30)]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $anual = DB::table('plan')->where('nombre_plan', 'Premium Anual')->value('id');

        if ($anual !== null && ! DB::table('suscripcion')->where('fk_plan', $anual)->exists()) {
            DB::table('plan')->where('id', $anual)->delete();
        }

        DB::table('plan')->where('nombre_plan', 'Premium Mensual')->update(['nombre_plan' => 'Premium']);

        Schema::table('suscripcion', function (Blueprint $table) {
            $table->dropColumn('vence_at');
        });

        Schema::table('plan', function (Blueprint $table) {
            $table->dropColumn('duracion_dias');
        });
    }
};
