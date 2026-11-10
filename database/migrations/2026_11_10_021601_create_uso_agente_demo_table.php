<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Each AI agent use made from the demo account, to enforce its daily quota.
     */
    public function up(): void
    {
        Schema::create('uso_agente_demo', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fk_user')->constrained('users')->cascadeOnDelete();
            $table->string('agente', 20);
            $table->timestamp('created_at')->useCurrent();

            $table->index(['fk_user', 'agente', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('uso_agente_demo');
    }
};
