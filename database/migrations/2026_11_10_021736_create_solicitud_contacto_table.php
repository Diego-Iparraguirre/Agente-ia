<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Contact requests sent from the landing page ("Contáctanos").
     */
    public function up(): void
    {
        Schema::create('solicitud_contacto', function (Blueprint $table) {
            $table->id();
            $table->string('nombres', 150);
            $table->string('empresa', 150);
            $table->string('correo', 100);
            $table->string('celular', 20)->nullable();
            $table->foreignId('fk_plan')->nullable()->constrained('plan')->nullOnDelete();
            $table->text('mensaje');
            $table->boolean('atendido')->default(false);
            $table->timestamp('atendido_at')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamps();

            $table->index(['atendido', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('solicitud_contacto');
    }
};
