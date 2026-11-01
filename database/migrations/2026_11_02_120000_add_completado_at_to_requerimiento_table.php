<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Date when a requirement covered all its vacancies (used by the data retention policy).
     */
    public function up(): void
    {
        Schema::table('requerimiento', function (Blueprint $table) {
            $table->timestamp('completado_at')->nullable()->after('estado');
        });

        // Existing completed requirements: date of their last hire, or now.
        foreach (DB::table('requerimiento')->where('estado', 'completo')->pluck('id') as $id) {
            $ultimaContratacion = DB::table('postulacion')
                ->where('fk_requerimiento', $id)
                ->where('estado', 'contratado')
                ->max('updated_at');

            DB::table('requerimiento')->where('id', $id)->update(['completado_at' => $ultimaContratacion ?? now()]);
        }
    }

    public function down(): void
    {
        Schema::table('requerimiento', function (Blueprint $table) {
            $table->dropColumn('completado_at');
        });
    }
};
