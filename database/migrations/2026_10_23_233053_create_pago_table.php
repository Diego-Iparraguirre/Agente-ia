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
        Schema::create('pago', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fk_suscripcion')->constrained('suscripcion');
            $table->decimal('monto', 10, 2);
            $table->string('metodo', 50)->default('yape');
            $table->string('telefono_yape', 20)->nullable();
            $table->string('transaccion_id', 100)->nullable()->unique();
            $table->boolean('estado')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pago');
    }
};
