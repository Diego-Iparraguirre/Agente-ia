<?php

namespace App\Services\Plan;

use App\Models\Pago;
use App\Models\Plan;
use App\Models\Suscripcion;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Resolves and changes the plan of the organization. The subscription is
 * global: the active plan applies to every user of the system. There is no
 * free plan: without a valid subscription the organization has no plan.
 * Payments are simulated (academic prototype): no real money is processed.
 */
class PlanOrganizacion
{
    /**
     * Resolved plan cache: null = not resolved yet, false = no active plan.
     */
    private Plan|false|null $planActual = null;

    /**
     * Current paid plan of the organization, or null when no plan is active
     * (never contracted or expired): the system works, but without AI agents.
     */
    public function planActual(): ?Plan
    {
        $this->planActual ??= Suscripcion::vigente()?->plan ?? false;

        return $this->planActual ?: null;
    }

    /**
     * Whether the current plan unlocks the AI agents (n8n assistants and scanners).
     */
    public function permiteAgentes(): bool
    {
        return $this->planActual()?->permiteAgentes() === true;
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
        if ((float) $plan->precio <= 0) {
            throw new InvalidArgumentException('El plan no tiene un precio válido.');
        }

        $pago = DB::transaction(function () use ($plan, $admin, $datosPago): Pago {
            // Computed inside the transaction, before closing the current period.
            $venceAt = $this->calcularVencimiento($plan);

            Suscripcion::query()->activas()->lockForUpdate()->update(['estado' => false]);

            $suscripcion = Suscripcion::create([
                'fk_user' => $admin->getKey(),
                'fk_plan' => $plan->getKey(),
                'estado' => true,
                'vence_at' => $venceAt,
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
     * Expiration date that a new payment of the plan would get.
     * Paying while a paid period is still valid (renewal, switching between
     * Monthly and Annual, or between Básico and Superior) adds the new period
     * after the current expiration, so no paid days are lost.
     */
    public function calcularVencimiento(Plan $plan): ?Carbon
    {
        if (! $plan->esRecurrente()) {
            return null;
        }

        $vigente = Suscripcion::vigente();
        $base = now();

        if ($vigente?->vence_at !== null && $vigente->vence_at->greaterThan($base)) {
            $base = $vigente->vence_at->copy();
        }

        return $base->addDays($plan->duracion_dias);
    }

    /**
     * Whether paying the plan now would renew (extend) the current paid period.
     */
    public function esRenovacion(Plan $plan): bool
    {
        return $this->planActual()?->is($plan) === true && $plan->esRecurrente();
    }

    /**
     * Latest expired subscription when the organization has no active plan left.
     */
    public function suscripcionVencida(): ?Suscripcion
    {
        return $this->suscripcionVigente() === null ? Suscripcion::ultimaVencida() : null;
    }

    /**
     * Monthly plan of the given tier, used to compute the savings of the annual one.
     */
    public function planMensual(string $nivel = Plan::NIVEL_SUPERIOR): ?Plan
    {
        $nombre = Plan::niveles()[$nivel]['mensual'] ?? Plan::SUPERIOR_MENSUAL;

        return Plan::query()->porNombre($nombre)->first();
    }
}
