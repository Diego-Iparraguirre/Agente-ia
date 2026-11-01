<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Profile of the organization: receiver of the payment receipts.
     */
    public function up(): void
    {
        Schema::create('empresa', function (Blueprint $table) {
            $table->id();
            $table->enum('tipo_documento', ['RUC', 'DNI']);
            $table->string('numero_documento', 11);
            $table->string('razon_social', 150);
            $table->string('direccion', 255);
            $table->string('correo', 100);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('empresa');
    }
};
