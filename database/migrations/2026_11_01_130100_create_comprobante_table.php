<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Electronic receipts (invoice / sales receipt) of the simulated payments.
     * Issuer and receiver data are copied at issue time so they never change later.
     */
    public function up(): void
    {
        Schema::create('comprobante', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fk_pago')->unique()->constrained('pago')->cascadeOnDelete();
            $table->enum('tipo', ['factura', 'boleta']);
            $table->string('serie', 4);
            $table->unsignedInteger('correlativo');

            $table->string('emisor_ruc', 11);
            $table->string('emisor_razon_social', 150);
            $table->string('emisor_direccion', 255);
            $table->string('emisor_correo', 100);

            $table->enum('receptor_tipo_documento', ['RUC', 'DNI']);
            $table->string('receptor_numero_documento', 11);
            $table->string('receptor_razon_social', 150);
            $table->string('receptor_direccion', 255);
            $table->string('receptor_correo', 100);

            $table->string('descripcion', 255);
            $table->string('moneda', 3)->default('PEN');
            $table->decimal('op_gravada', 10, 2);
            $table->decimal('igv', 10, 2);
            $table->decimal('total', 10, 2);

            $table->string('hash', 64)->unique();
            $table->string('ruta_documento', 255)->nullable();
            $table->string('hash_archivo', 64)->nullable();
            $table->timestamp('emitido_at');
            $table->timestamps();

            $table->unique(['serie', 'correlativo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comprobante');
    }
};
