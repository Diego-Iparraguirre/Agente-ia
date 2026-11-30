<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('solicitud_soporte', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('fk_user')->constrained('users');
            $table->string('tipo', 30);
            $table->string('asunto', 150);
            $table->text('mensaje');
            $table->string('estado', 20)->default('pendiente');
            $table->timestamp('atendido_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('solicitud_soporte');
    }
};
