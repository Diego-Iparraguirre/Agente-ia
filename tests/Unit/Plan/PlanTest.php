<?php

namespace Tests\Unit\Plan;

use App\Models\Pago;
use App\Models\Plan;
use Tests\TestCase;

class PlanTest extends TestCase
{
    public function test_free_and_premium_helpers(): void
    {
        $gratuito = new Plan(['nombre_plan' => Plan::GRATUITO, 'precio' => '0.00', 'permite_agentes' => false]);
        $premium = new Plan(['nombre_plan' => Plan::PREMIUM_MENSUAL, 'precio' => '49.90', 'permite_agentes' => true, 'duracion_dias' => 30]);

        $this->assertTrue($gratuito->esGratuito());
        $this->assertFalse($gratuito->permiteAgentes());
        $this->assertSame('S/ 0.00', $gratuito->precioFormateado());

        $this->assertFalse($premium->esGratuito());
        $this->assertTrue($premium->esPremium());
        $this->assertTrue($premium->permiteAgentes());
        $this->assertSame('S/ 49.90', $premium->precioFormateado());
    }

    public function test_billing_periods_and_annual_savings(): void
    {
        $gratuito = new Plan(['nombre_plan' => Plan::GRATUITO, 'precio' => '0.00', 'permite_agentes' => false]);
        $mensual = new Plan(['nombre_plan' => Plan::PREMIUM_MENSUAL, 'precio' => '49.90', 'permite_agentes' => true, 'duracion_dias' => 30]);
        $anual = new Plan(['nombre_plan' => Plan::PREMIUM_ANUAL, 'precio' => '538.90', 'permite_agentes' => true, 'duracion_dias' => 365]);

        $this->assertFalse($gratuito->esRecurrente());
        $this->assertSame('sin costo', $gratuito->periodoEtiqueta());

        $this->assertTrue($mensual->esRecurrente());
        $this->assertSame('por mes', $mensual->periodoEtiqueta());
        $this->assertSame('Mensual', $mensual->modalidad());

        $this->assertSame('por año', $anual->periodoEtiqueta());
        $this->assertSame('Anual', $anual->modalidad());

        // 12 monthly payments = S/ 598.80, so S/ 538.90 saves 10%.
        $this->assertSame(10, $anual->ahorroFrente($mensual));
        $this->assertNull($mensual->ahorroFrente($mensual));
        $this->assertNull($gratuito->ahorroFrente($mensual));
    }

    public function test_payment_method_labels(): void
    {
        $this->assertSame('Yape', (new Pago(['metodo' => Pago::METODO_YAPE]))->metodoEtiqueta());
        $this->assertSame('Plin', (new Pago(['metodo' => Pago::METODO_PLIN]))->metodoEtiqueta());
        $this->assertSame('Tarjeta', (new Pago(['metodo' => Pago::METODO_TARJETA]))->metodoEtiqueta());
    }
}
