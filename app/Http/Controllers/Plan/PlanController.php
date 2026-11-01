<?php

namespace App\Http\Controllers\Plan;

use App\Http\Controllers\Controller;
use App\Http\Requests\Plan\ConfirmarPagoRequest;
use App\Models\Empresa;
use App\Models\Pago;
use App\Models\Plan;
use App\Services\Plan\EmisionComprobantes;
use App\Services\Plan\PlanOrganizacion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Plans and simulated payments. The subscription is global to the organization:
 * when the admin activates Premium, the AI agents are unlocked for every user.
 */
class PlanController extends Controller
{
    public function __construct(
        private readonly PlanOrganizacion $planOrganizacion,
        private readonly EmisionComprobantes $emisionComprobantes,
    ) {}

    /**
     * Plans comparison, current plan and payment history.
     */
    public function index(Request $request): View
    {
        $pagos = $request->user()->puedeGestionarPlan()
            ? Pago::query()
                ->with(['suscripcion.plan', 'suscripcion.user', 'comprobante'])
                ->latest('id')
                ->paginate(10)
            : null;

        return view('planes.index', [
            'planes' => Plan::query()->orderBy('precio')->get(),
            'planActual' => $this->planOrganizacion->planActual(),
            'suscripcion' => $this->planOrganizacion->suscripcionVigente()?->load('user'),
            'suscripcionVencida' => $this->planOrganizacion->suscripcionVencida(),
            'planMensual' => $this->planOrganizacion->planMensual(),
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
            'empresa' => Empresa::actual(),
            'venceAt' => $this->planOrganizacion->calcularVencimiento($plan),
            'esRenovacion' => $this->planOrganizacion->esRenovacion($plan),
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

        $esRenovacion = $this->planOrganizacion->esRenovacion($plan);
        $receptor = $request->datosReceptor();

        // The billing data at checkout also updates the organization profile.
        Empresa::guardarPerfil($receptor);

        $pago = $this->planOrganizacion->activarPlan($plan, $request->user(), $request->datosPago());
        $venceAt = $pago->suscripcion->vence_at;
        $comprobante = $this->emisionComprobantes->emitir($pago, $receptor);

        auditar(
            'plan.pago',
            'Pagó '.$plan->precioFormateado().' por '.$plan->nombre_plan.' ('.$pago->metodoEtiqueta().') · '
                .($comprobante->esFactura() ? 'Factura ' : 'Boleta ').$comprobante->numero(),
            $pago
        );

        $mensaje = $esRenovacion
            ? 'Pago simulado confirmado ('.$pago->transaccion_id.'). El plan '.$plan->nombre_plan.' se renovó'
            : 'Pago simulado confirmado ('.$pago->transaccion_id.'). El plan '.$plan->nombre_plan.' ya está activo para toda la organización';

        return redirect()
            ->route('planes.index')
            ->with('success', $mensaje.($venceAt ? ' hasta el '.$venceAt->format('d/m/Y').'.' : '.')
                .' '.($comprobante->esFactura() ? 'Factura' : 'Boleta').' '.$comprobante->numero().' emitida.');
    }

    /**
     * Download the electronic receipt of a payment. Payments made before receipts
     * existed get theirs issued now with the current company profile.
     */
    public function descargarComprobante(Request $request, Pago $pago): StreamedResponse|RedirectResponse
    {
        abort_unless($request->user()->puedeGestionarPlan(), 403, 'Solo un administrador puede descargar comprobantes.');

        $comprobante = $pago->comprobante;

        if (! $comprobante) {
            $empresa = Empresa::actual();

            if (! $empresa) {
                return redirect()
                    ->route('configuracion.index')
                    ->with('warning', 'Completa los datos de la empresa en Configuración para emitir el comprobante.');
            }

            $comprobante = $this->emisionComprobantes->emitir($pago->loadMissing('suscripcion.plan'), $empresa->datosReceptor());

            auditar('plan.comprobante', 'Emitió el comprobante '.$comprobante->numero().' de un pago anterior', $comprobante);
        } elseif (! $comprobante->ruta_documento || ! Storage::disk('local')->exists($comprobante->ruta_documento)) {
            $this->emisionComprobantes->generarPdf($comprobante);
        }

        return Storage::disk('local')->download(
            $comprobante->ruta_documento,
            $comprobante->nombreArchivo(),
            ['Content-Type' => 'application/pdf']
        );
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

        auditar('plan.gratuito', 'Cambió la organización al plan gratuito');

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

        // A plan without expiration cannot be bought twice; recurring plans can be renewed.
        if ($this->planOrganizacion->planActual()->is($plan) && ! $plan->esRecurrente()) {
            return 'La organización ya tiene el plan '.$plan->nombre_plan.' activo.';
        }

        return null;
    }
}
