<?php

namespace App\Http\Controllers\Inicio;

use App\Http\Controllers\Controller;
use App\Http\Requests\Inicio\VerificarArchivoRequest;
use App\Models\ActaContratacion;
use App\Models\Comprobante;
use App\Models\FirmaRequerimiento;
use App\Models\Plan;
use App\Models\VisitaPagina;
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

        if (! auth()->check()) {
            VisitaPagina::create(['ip' => request()->ip()]);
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
     * Find a signed requirement, a closing act or a receipt by its SHA-256 code and open its public verification page.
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

        if (Comprobante::query()->where('hash', $codigo)->exists()) {
            return redirect()->route('planes.verificarComprobante', ['hash' => $codigo]);
        }

        return $volver->withErrors(['codigo' => 'No encontramos ningún documento firmado con ese código.'], 'verificacion');
    }

    /**
     * Compare the SHA-256 of an uploaded PDF with the file hash stored for every issued
     * document. A match opens that document's verification page; the upload is never stored.
     */
    public function verificarArchivo(VerificarArchivoRequest $request): RedirectResponse
    {
        $hashArchivo = hash_file('sha256', $request->file('archivo')->getRealPath());

        $destino = match (true) {
            ($firma = FirmaRequerimiento::query()->where('hash_archivo', $hashArchivo)->first()) !== null => route('requerimientos.verificar', ['hash' => $firma->hash]),
            ($acta = ActaContratacion::query()->where('hash_archivo', $hashArchivo)->first()) !== null => route('postulaciones.verificarActa', ['hash' => $acta->hash]),
            ($comprobante = Comprobante::query()->where('hash_archivo', $hashArchivo)->first()) !== null => route('planes.verificarComprobante', ['hash' => $comprobante->hash]),
            default => null,
        };

        if ($destino === null) {
            return redirect()->to(url('/').'#verificar')->withErrors([
                'archivo' => 'El archivo no coincide con ningún documento emitido por el sistema. Puede haber sido modificado o no ser un documento original.',
            ], 'verificacionArchivo');
        }

        return redirect()->to($destino)->with('archivo_verificado', true);
    }
}
