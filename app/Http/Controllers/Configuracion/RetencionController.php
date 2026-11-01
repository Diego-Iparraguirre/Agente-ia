<?php

namespace App\Http\Controllers\Configuracion;

use App\Http\Controllers\Controller;
use App\Services\Configuracion\Ajustes;
use App\Services\Configuracion\RetencionDatos;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Configuración › Retención de datos: manual purge of external candidates
 * that were never hired, with preview and password confirmation. Admin only.
 */
class RetencionController extends Controller
{
    public function __construct(
        private readonly RetencionDatos $retencion,
        private readonly Ajustes $ajustes,
    ) {}

    public function index(Request $request): View
    {
        $this->autorizar($request);

        return view('configuracion.retencion', [
            'dias' => $this->retencion->dias(),
            'resumen' => $this->retencion->resumen(),
            'minimo' => RetencionDatos::DIAS_MINIMO,
            'maximo' => RetencionDatos::DIAS_MAXIMO,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $this->autorizar($request);

        $datos = $request->validate([
            'dias' => ['required', 'integer', 'min:'.RetencionDatos::DIAS_MINIMO, 'max:'.RetencionDatos::DIAS_MAXIMO],
        ], [
            'dias.min' => 'El plazo mínimo es de '.RetencionDatos::DIAS_MINIMO.' días.',
            'dias.max' => 'El plazo máximo es de '.RetencionDatos::DIAS_MAXIMO.' días.',
        ]);

        $this->ajustes->guardar(RetencionDatos::CLAVE_DIAS, $datos['dias']);

        auditar('configuracion.retencion', 'Cambió el plazo de retención de candidatos a '.$datos['dias'].' días');

        return back()->with('success', 'Plazo de retención actualizado a '.$datos['dias'].' días.');
    }

    public function depurar(Request $request): RedirectResponse
    {
        $this->autorizar($request);

        $request->validate(
            ['password' => ['bail', 'required', 'string', 'current_password'], 'origen' => ['nullable', 'string']],
            ['password.required' => 'Ingresa tu contraseña actual.', 'password.current_password' => 'Contraseña incorrecta']
        );

        $resultado = $this->retencion->depurar();

        if ($resultado['candidatos'] === 0) {
            return back()->with('warning', 'No había candidatos para depurar con el plazo actual.');
        }

        auditar('datos.depuracion', sprintf(
            'Depuró %d candidato(s) externo(s), %d postulación(es) y %d archivo(s) de CV (plazo de %d días)',
            $resultado['candidatos'], $resultado['postulaciones'], $resultado['archivos'], $this->retencion->dias()
        ));

        return back()->with('success', sprintf(
            'Depuración completada: %d candidato(s), %d postulación(es) y %d archivo(s) eliminados.',
            $resultado['candidatos'], $resultado['postulaciones'], $resultado['archivos']
        ));
    }

    private function autorizar(Request $request): void
    {
        abort_unless($request->user()->puedeAdministrarSistema(), 403, 'Solo un administrador puede gestionar la retención de datos.');
    }
}
