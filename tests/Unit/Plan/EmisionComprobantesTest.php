<?php

namespace Tests\Unit\Plan;

use App\Services\Plan\EmisionComprobantes;
use Tests\TestCase;

class EmisionComprobantesTest extends TestCase
{
    public function test_prices_with_igv_are_split_exactly(): void
    {
        $emision = new EmisionComprobantes;

        $this->assertSame(['op_gravada' => '42.29', 'igv' => '7.61', 'total' => '49.90'], $emision->calcularMontos('49.90'));
        $this->assertSame(['op_gravada' => '456.69', 'igv' => '82.21', 'total' => '538.90'], $emision->calcularMontos('538.90'));

        foreach (['0.01', '1.00', '49.90', '99.99', '538.90', '1234.56'] as $total) {
            $montos = $emision->calcularMontos($total);
            $this->assertSame((int) round($total * 100), (int) round($montos['op_gravada'] * 100) + (int) round($montos['igv'] * 100));
        }
    }

    public function test_amount_in_words(): void
    {
        $emision = new EmisionComprobantes;

        $this->assertSame('SON: CUARENTA Y NUEVE CON 90/100 SOLES', $emision->montoEnLetras('49.90'));
        $this->assertSame('SON: QUINIENTOS TREINTA Y OCHO CON 90/100 SOLES', $emision->montoEnLetras('538.90'));
        $this->assertSame('SON: UNO CON 00/100 SOLES', $emision->montoEnLetras('1.00'));
        $this->assertSame('SON: CERO CON 05/100 SOLES', $emision->montoEnLetras('0.05'));
    }
}
