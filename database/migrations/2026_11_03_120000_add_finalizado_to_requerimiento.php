<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * "finalizado": the requirement's cycle ended and its staff is no longer needed.
     */
    public function up(): void
    {
        Schema::table('requerimiento', function (Blueprint $table) {
            $table->enum('estado', ['pendiente', 'firmado', 'completo', 'finalizado'])->default('pendiente')->change();
            $table->timestamp('finalizado_at')->nullable()->after('completado_at');
        });
    }

    public function down(): void
    {
        DB::table('requerimiento')->where('estado', 'finalizado')->update(['estado' => 'completo']);

        Schema::table('requerimiento', function (Blueprint $table) {
            $table->dropColumn('finalizado_at');
            $table->enum('estado', ['pendiente', 'firmado', 'completo'])->default('pendiente')->change();
        });
    }
};
