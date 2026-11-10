<?php

namespace Tests\Concerns;

use App\Models\Plan;
use App\Models\Suscripcion;
use App\Models\User;
use App\Services\Plan\PlanOrganizacion;

/**
 * Activates the Premium plan for the organization so the AI agent features
 * (assistant, CV extraction, LinkedIn scan) are available in the test.
 */
trait ConPlanPremium
{
    protected function activarPlanPremium(?User $admin = null, string $plan = Plan::PREMIUM_MENSUAL): Suscripcion
    {
        $planPremium = Plan::query()->porNombre($plan)->firstOrFail();

        $suscripcion = Suscripcion::create([
            'fk_user' => ($admin ?? User::factory()->admin()->create())->getKey(),
            'fk_plan' => $planPremium->getKey(),
            'estado' => true,
            'vence_at' => now()->addDays($planPremium->duracion_dias),
        ]);

        $this->olvidarPlanResuelto();

        return $suscripcion;
    }

    /**
     * Drop the cached plan so the next resolution reads the database again.
     */
    protected function olvidarPlanResuelto(): void
    {
        app()->forgetInstance(PlanOrganizacion::class);
        app()->forgetScopedInstances();
    }
}
