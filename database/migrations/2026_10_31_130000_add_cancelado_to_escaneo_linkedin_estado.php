<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Allow users to stop a LinkedIn scan.
     */
    public function up(): void
    {
        Schema::table('escaneo_linkedin', function (Blueprint $table) {
            $table->enum('estado', ['en_cola', 'en_proceso', 'completado', 'fallido', 'cancelado'])
                ->default('en_cola')
                ->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('escaneo_linkedin')->where('estado', 'cancelado')->update(['estado' => 'fallido']);

        Schema::table('escaneo_linkedin', function (Blueprint $table) {
            $table->enum('estado', ['en_cola', 'en_proceso', 'completado', 'fallido'])
                ->default('en_cola')
                ->change();
        });
    }
};
