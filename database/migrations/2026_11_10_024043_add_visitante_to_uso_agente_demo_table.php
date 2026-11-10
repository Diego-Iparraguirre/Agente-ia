<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The demo AI quota is counted per visitor (session token), with a cap per IP.
     */
    public function up(): void
    {
        Schema::table('uso_agente_demo', function (Blueprint $table) {
            $table->uuid('visitante')->nullable()->after('agente');
            $table->string('ip', 45)->nullable()->after('visitante');

            $table->index(['visitante', 'agente', 'created_at']);
            $table->index(['ip', 'agente', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('uso_agente_demo', function (Blueprint $table) {
            $table->dropIndex(['visitante', 'agente', 'created_at']);
            $table->dropIndex(['ip', 'agente', 'created_at']);
            $table->dropColumn(['visitante', 'ip']);
        });
    }
};
