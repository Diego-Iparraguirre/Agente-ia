<?php

namespace App\Http\Controllers\Configuracion;

use App\Http\Controllers\Controller;
use App\Http\Requests\Configuracion\ActualizarEmpresaRequest;
use App\Models\Empresa;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Organization settings: company profile used as the receiver of payment receipts.
 */
class ConfiguracionController extends Controller
{
    public function index(): View
    {
        return view('configuracion.index', [
            'empresa' => Empresa::actual(),
            'emisor' => config('facturacion.emisor'),
        ]);
    }

    public function actualizarEmpresa(ActualizarEmpresaRequest $request): RedirectResponse
    {
        $empresa = Empresa::guardarPerfil($request->validated());

        auditar('configuracion.empresa', 'Actualizó los datos de la empresa ('.$empresa->tipo_documento.' '.$empresa->numero_documento.')', $empresa);

        return redirect()
            ->route('configuracion.index')
            ->with('success', 'Datos de la empresa actualizados. Se usarán en los próximos comprobantes.');
    }
}
