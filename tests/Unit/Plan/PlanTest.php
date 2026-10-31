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
        $premium = new Plan(['nombre_plan' => Plan::PREMIUM, 'precio' => '49.90', 'permite_agentes' => true]);

        $this->assertTrue($gratuito->esGratuito());
        $this->assertFalse($gratuito->permiteAgentes());
        $this->assertSame('S/ 0.00', $gratuito->precioFormateado());

        $this->assertFalse($premium->esGratuito());
        $this->assertTrue($premium->esPremium());
        $this->assertTrue($premium->permiteAgentes());
        $this->assertSame('S/ 49.90', $premium->precioFormateado());
    }

    public function test_payment_method_labels(): void
    {
        $this->assertSame('Yape', (new Pago(['metodo' => Pago::METODO_YAPE]))->metodoEtiqueta());
        $this->assertSame('Plin', (new Pago(['metodo' => Pago::METODO_PLIN]))->metodoEtiqueta());
        $this->assertSame('Tarjeta', (new Pago(['metodo' => Pago::METODO_TARJETA]))->metodoEtiqueta());
    }
}
