<?php

namespace App\Services\Plan;

use App\Models\Pago;
use App\Models\Plan;
use App\Models\Suscripcion;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Resolves and changes the plan of the organization. The subscription is
 * global: the active plan applies to every user of the system.
 * Payments are simulated (academic prototype): no real money is processed.
 */
class PlanOrganizacion
{
    private ?Plan $planActual = null;

    /**
     * Current plan of the organization; Free when there is no active subscription.
     */
    public function planActual(): Plan
    {
        return $this->planActual ??= Suscripcion::vigente()?->plan ?? $this->planGratuito();
    }

    /**
     * Whether the current plan unlocks the AI agents (n8n assistants and scanners).
     */
    public function permiteAgentes(): bool
    {
        return $this->planActual()->permiteAgentes();
    }

    public function suscripcionVigente(): ?Suscripcion
    {
        return Suscripcion::vigente();
    }

    /**
     * Activate a paid plan for the whole organization with a simulated, approved payment.
     *
     * @param  array{metodo: string, celular?: ?string, referencia?: ?string}  $datosPago
     */
    public function activarPlan(Plan $plan, User $admin, array $datosPago): Pago
    {
        if ($plan->esGratuito()) {
            throw new InvalidArgumentException('El plan gratuito no requiere pago.');
        }

        $pago = DB::transaction(function () use ($plan, $admin, $datosPago): Pago {
            Suscripcion::query()->activas()->lockForUpdate()->update(['estado' => false]);

            $suscripcion = Suscripcion::create([
                'fk_user' => $admin->getKey(),
                'fk_plan' => $plan->getKey(),
                'estado' => true,
            ]);

            return Pago::create([
                'fk_suscripcion' => $suscripcion->getKey(),
                'monto' => $plan->precio,
                'metodo' => $datosPago['metodo'],
                'telefono_yape' => $datosPago['celular'] ?? null,
                'transaccion_id' => 'SIM-'.Str::upper(Str::random(12)),
                'referencia' => $datosPago['referencia'] ?? null,
                'estado' => true,
            ]);
        });

        $this->planActual = null;

        return $pago;
    }

    /**
     * Downgrade the organization to the Free plan (agents become locked for everyone).
     */
    public function volverAGratuito(User $admin): void
    {
        DB::transaction(function () use ($admin): void {
            Suscripcion::query()->activas()->lockForUpdate()->update(['estado' => false]);

            $gratuito = $this->planGratuito();

            if ($gratuito->exists) {
                Suscripcion::create([
                    'fk_user' => $admin->getKey(),
                    'fk_plan' => $gratuito->getKey(),
                    'estado' => true,
                ]);
            }
        });

        $this->planActual = null;
    }

    public function planGratuito(): Plan
    {
        return Plan::query()->porNombre(Plan::GRATUITO)->first()
            ?? new Plan(['nombre_plan' => Plan::GRATUITO, 'precio' => '0.00', 'permite_agentes' => false]);
    }

    public function planPremium(): ?Plan
    {
        return Plan::query()->porNombre(Plan::PREMIUM)->first();
    }
}
