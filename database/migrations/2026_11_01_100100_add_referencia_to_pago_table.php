<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Store a masked, non-sensitive reference of the simulated payment
     * (for example "Visa •••• 4242" or "Yape •••• 678").
     */
    public function up(): void
    {
        Schema::table('pago', function (Blueprint $table) {
            $table->string('referencia', 40)->nullable()->after('transaccion_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pago', function (Blueprint $table) {
            $table->dropColumn('referencia');
        });
    }
};
