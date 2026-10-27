<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('empleado', function (Blueprint $table) {
            $table->date('fec_incorporacion')->nullable()->after('fk_rol');
        });

        DB::table('empleado')
            ->whereNull('fec_incorporacion')
            ->update(['fec_incorporacion' => now()->toDateString()]);

        Schema::table('empleado', function (Blueprint $table) {
            $table->date('fec_incorporacion')->nullable(false)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('empleado', function (Blueprint $table) {
            $table->dropColumn('fec_incorporacion');
        });
    }
};
