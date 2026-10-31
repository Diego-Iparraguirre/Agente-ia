<?php

namespace App\Http\Controllers\Plan;

use App\Http\Controllers\Controller;
use App\Http\Requests\Plan\ConfirmarPagoRequest;
use App\Models\Pago;
use App\Models\Plan;
use App\Services\Plan\PlanOrganizacion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Plans and simulated payments. The subscription is global to the organization:
 * when the admin activates Premium, the AI agents are unlocked for every user.
 */
class PlanController extends Controller
{
    public function __construct(private readonly PlanOrganizacion $planOrganizacion) {}

    /**
     * Plans comparison, current plan and payment history.
     */
    public function index(Request $request): View
    {
        $pagos = $request->user()->puedeGestionarPlan()
            ? Pago::query()
                ->with(['suscripcion.plan', 'suscripcion.user'])
                ->latest('id')
                ->paginate(10)
            : null;

        return view('planes.index', [
            'planes' => Plan::query()->orderBy('precio')->get(),
            'planActual' => $this->planOrganizacion->planActual(),
            'suscripcion' => $this->planOrganizacion->suscripcionVigente()?->load('user'),
            'pagos' => $pagos,
        ]);
    }

    /**
     * Simulated checkout for a paid plan.
     */
    public function pago(Request $request, Plan $plan): View|RedirectResponse
    {
        abort_unless($request->user()->puedeGestionarPlan(), 403, 'Solo un administrador puede contratar planes.');

        if ($aviso = $this->avisoContratacion($plan)) {
            return redirect()->route('planes.index')->with('warning', $aviso);
        }

        return view('planes.pago', [
            'plan' => $plan,
            'codigoQr' => 'PAGO-SIMULADO|'.config('app.name').'|'.$plan->nombre_plan.'|'.$plan->precio,
        ]);
    }

    /**
     * Confirm the simulated payment and activate the plan for the whole organization.
     */
    public function confirmarPago(ConfirmarPagoRequest $request, Plan $plan): RedirectResponse
    {
        if ($aviso = $this->avisoContratacion($plan)) {
            return redirect()->route('planes.index')->with('warning', $aviso);
        }

        $pago = $this->planOrganizacion->activarPlan($plan, $request->user(), $request->datosPago());

        return redirect()
            ->route('planes.index')
            ->with('success', 'Pago simulado confirmado ('.$pago->transaccion_id.'). El plan '.$plan->nombre_plan.' ya está activo para toda la organización.');
    }

    /**
     * Downgrade the organization to the Free plan.
     */
    public function volverAGratuito(Request $request): RedirectResponse
    {
        abort_unless($request->user()->puedeGestionarPlan(), 403, 'Solo un administrador puede cambiar el plan.');

        if ($this->planOrganizacion->planActual()->esGratuito()) {
            return redirect()->route('planes.index')->with('warning', 'La organización ya está en el plan gratuito.');
        }

        $this->planOrganizacion->volverAGratuito($request->user());

        return redirect()
            ->route('planes.index')
            ->with('success', 'La organización volvió al plan gratuito. Los agentes de IA quedaron deshabilitados.');
    }

    /**
     * Warning when the plan cannot be contracted, or null when the checkout can proceed.
     */
    private function avisoContratacion(Plan $plan): ?string
    {
        if ($plan->esGratuito()) {
            return 'El plan gratuito no requiere pago.';
        }

        if ($this->planOrganizacion->planActual()->is($plan)) {
            return 'La organización ya tiene el plan '.$plan->nombre_plan.' activo.';
        }

        return null;
    }
}
