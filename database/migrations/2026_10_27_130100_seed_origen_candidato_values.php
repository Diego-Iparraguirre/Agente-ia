<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Seed the three candidate origins required by the recruitment module.
     */
    public function up(): void
    {
        foreach (['Interno', 'CV', 'LinkedIn'] as $origen) {
            DB::table('origen_candidato')->updateOrInsert(
                ['nombre_origen' => $origen],
                []
            );
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (['Interno', 'CV', 'LinkedIn'] as $origen) {
            $id = DB::table('origen_candidato')
                ->where('nombre_origen', $origen)
                ->value('id');

            if ($id === null) {
                continue;
            }

            $enUso = DB::table('postulacion')->where('fk_origen', $id)->exists();

            if (! $enUso) {
                DB::table('origen_candidato')->where('id', $id)->delete();
            }
        }
    }
};
