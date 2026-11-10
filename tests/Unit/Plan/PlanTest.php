<?php

namespace Tests\Unit\Plan;

use App\Models\Pago;
use App\Models\Plan;
use Tests\TestCase;

class PlanTest extends TestCase
{
    public function test_tier_helpers(): void
    {
        $basico = new Plan(['nombre_plan' => Plan::BASICO_MENSUAL, 'precio' => '29.90', 'permite_agentes' => false, 'duracion_dias' => 30]);
        $superior = new Plan(['nombre_plan' => Plan::SUPERIOR_MENSUAL, 'precio' => '49.90', 'permite_agentes' => true, 'duracion_dias' => 30]);

        $this->assertFalse($basico->esSuperior());
        $this->assertFalse($basico->permiteAgentes());
        $this->assertSame(Plan::NIVEL_BASICO, $basico->nivel());
        $this->assertSame('S/ 29.90', $basico->precioFormateado());

        $this->assertTrue($superior->esSuperior());
        $this->assertTrue($superior->permiteAgentes());
        $this->assertSame(Plan::NIVEL_SUPERIOR, $superior->nivel());
        $this->assertSame('S/ 49.90', $superior->precioFormateado());
    }

    public function test_billing_periods_and_annual_savings(): void
    {
        $mensual = new Plan(['nombre_plan' => Plan::SUPERIOR_MENSUAL, 'precio' => '49.90', 'permite_agentes' => true, 'duracion_dias' => 30]);
        $anual = new Plan(['nombre_plan' => Plan::SUPERIOR_ANUAL, 'precio' => '538.90', 'permite_agentes' => true, 'duracion_dias' => 365]);
        $basicoMensual = new Plan(['nombre_plan' => Plan::BASICO_MENSUAL, 'precio' => '29.90', 'permite_agentes' => false, 'duracion_dias' => 30]);
        $basicoAnual = new Plan(['nombre_plan' => Plan::BASICO_ANUAL, 'precio' => '322.90', 'permite_agentes' => false, 'duracion_dias' => 365]);

        $this->assertTrue($mensual->esRecurrente());
        $this->assertFalse($mensual->esAnual());
        $this->assertSame('por mes', $mensual->periodoEtiqueta());
        $this->assertSame('Mensual', $mensual->modalidad());

        $this->assertTrue($anual->esAnual());
        $this->assertSame('por año', $anual->periodoEtiqueta());
        $this->assertSame('Anual', $anual->modalidad());

        // 12 monthly payments = S/ 598.80, so S/ 538.90 saves 10%.
        $this->assertSame(10, $anual->ahorroFrente($mensual));
        $this->assertSame(10, $basicoAnual->ahorroFrente($basicoMensual));
        $this->assertNull($mensual->ahorroFrente($mensual));
    }

    public function test_payment_method_labels(): void
    {
        $this->assertSame('Yape', (new Pago(['metodo' => Pago::METODO_YAPE]))->metodoEtiqueta());
        $this->assertSame('Plin', (new Pago(['metodo' => Pago::METODO_PLIN]))->metodoEtiqueta());
        $this->assertSame('Tarjeta', (new Pago(['metodo' => Pago::METODO_TARJETA]))->metodoEtiqueta());
    }
}
