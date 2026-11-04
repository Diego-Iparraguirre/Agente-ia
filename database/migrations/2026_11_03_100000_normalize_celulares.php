<?php

use App\Support\Telefono;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Store every mobile number as 9 digits (+51 987 654 321 → 987654321).
     */
    public function up(): void
    {
        foreach (['persona', 'candidato_externo'] as $tabla) {
            DB::table($tabla)->whereNotNull('celular')->orderBy('id')->each(function (object $fila) use ($tabla): void {
                $normalizado = Telefono::normalizar($fila->celular);

                if ($normalizado !== $fila->celular) {
                    DB::table($tabla)->where('id', $fila->id)->update(['celular' => $normalizado]);
                }
            });
        }
    }

    /**
     * Normalization is not reversible (the original format is not kept).
     */
    public function down(): void {}
};
