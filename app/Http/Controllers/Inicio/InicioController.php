<?php

namespace App\Http\Controllers\Inicio;

use App\Http\Controllers\Controller;
use App\Models\ActaContratacion;
use App\Models\FirmaRequerimiento;
use App\Models\Plan;
use App\Services\Demo\CuentaDemo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Public landing page (sales channel) and the public lookup of signed documents by their code.
 */
class InicioController extends Controller
{
    /**
     * Sales landing page: features, plans by tier (monthly and annual), the
     * contact form and the one-click demo.
     */
    public function index(CuentaDemo $cuentaDemo): View|RedirectResponse
    {
        // Customer installations have no sales page: they go straight to the system.
        if (! config('app.sitio_venta')) {
            return redirect()->route(auth()->check() ? 'dashboard' : 'login');
        }

        $planes = Plan::query()->orderBy('precio')->get();

        $niveles = collect(Plan::niveles())
            ->map(fn (array $nombres): array => [
                'mensual' => $planes->firstWhere('nombre_plan', $nombres['mensual']),
                'anual' => $planes->firstWhere('nombre_plan', $nombres['anual']),
            ])
            ->filter(fn (array $nivel): bool => $nivel['mensual'] !== null)
            ->all();

        return view('welcome', [
            'planes' => $planes,
            'niveles' => $niveles,
            'demoHabilitada' => $cuentaDemo->habilitada(),
        ]);
    }

    /**
     * Find a signed requirement or a closing act by its SHA-256 code and open its public verification page.
     */
    public function verificarDocumento(Request $request): RedirectResponse
    {
        $codigo = mb_strtolower(trim((string) $request->query('codigo')));
        $volver = redirect()->to(url('/').'#verificar')->withInput(['codigo' => $codigo]);

        if (! preg_match('/^[a-f0-9]{64}$/', $codigo)) {
            return $volver->withErrors(['codigo' => 'El código debe tener 64 caracteres (letras de la a a la f y números).'], 'verificacion');
        }

        if (FirmaRequerimiento::query()->where('hash', $codigo)->exists()) {
            return redirect()->route('requerimientos.verificar', ['hash' => $codigo]);
        }

        if (ActaContratacion::query()->where('hash', $codigo)->exists()) {
            return redirect()->route('postulaciones.verificarActa', ['hash' => $codigo]);
        }

        return $volver->withErrors(['codigo' => 'No encontramos ningún documento firmado con ese código.'], 'verificacion');
    }
}
