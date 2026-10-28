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
        Schema::table('persona', function (Blueprint $table) {
            $table->string('celular', 20)->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     *
     * Reverting to NOT NULL requires that no null values exist.
     */
    public function down(): void
    {
        Schema::table('persona', function (Blueprint $table) {
            $table->string('celular', 20)->nullable(false)->change();
        });
    }
};
