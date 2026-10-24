<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('firma_requerimiento', function (Blueprint $table) {
            $table->string('hash_archivo', 64)->nullable()->after('hash');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('firma_requerimiento', function (Blueprint $table) {
            $table->dropColumn('hash_archivo');
        });
    }
};
