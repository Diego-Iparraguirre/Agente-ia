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
        Schema::create('firma_requerimiento', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fk_requerimiento')->constrained('requerimiento');
            $table->foreignId('fk_user')->constrained('users');
            $table->string('hash', 64)->nullable();
            $table->string('ip_origen', 45)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('firma_requerimiento');
    }
};
