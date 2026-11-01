<?php

namespace App\Http\Controllers\Configuracion;

use App\Http\Controllers\Controller;
use App\Services\Configuracion\Catalogos;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Configuración › Catálogos: departments, work modes and employee roles. Admin only.
 */
class CatalogoController extends Controller
{
    public function __construct(private readonly Catalogos $catalogos) {}

    public function index(Request $request, string $tipo = 'departamentos'): View
    {
        $this->autorizar($request);
        $definicion = $this->definicionOFallo($tipo);

        return view('configuracion.catalogos', [
            'tipo' => $tipo,
            'definicion' => $definicion,
            'definiciones' => $this->catalogos->definiciones(),
            'items' => $this->catalogos->items($tipo),
            'catalogos' => $this->catalogos,
        ]);
    }

    public function store(Request $request, string $tipo): RedirectResponse
    {
        $this->autorizar($request);
        $definicion = $this->definicionOFallo($tipo);
        $nombre = $this->validarNombre($request, $tipo);

        $item = $definicion['modelo']::create([$definicion['campo'] => $nombre]);

        auditar('configuracion.catalogo', 'Agregó «'.$nombre.'» a '.mb_strtolower($definicion['plural']), $item);

        return redirect()->route('configuracion.catalogos.index', $tipo)
            ->with('success', ucfirst($definicion['singular']).' «'.$nombre.'» agregado.');
    }

    public function update(Request $request, string $tipo, int $id): RedirectResponse
    {
        $this->autorizar($request);
        $definicion = $this->definicionOFallo($tipo);
        $item = $definicion['modelo']::query()->findOrFail($id);

        if ($motivo = $this->catalogos->motivoProtegido($tipo, $item)) {
            return back()->with('warning', $motivo.' No se puede renombrar.');
        }

        $anterior = (string) $item->getAttribute($definicion['campo']);
        $nombre = $this->validarNombre($request, $tipo, $id);

        $item->update([$definicion['campo'] => $nombre]);

        auditar('configuracion.catalogo', 'Renombró «'.$anterior.'» a «'.$nombre.'» en '.mb_strtolower($definicion['plural']), $item);

        return redirect()->route('configuracion.catalogos.index', $tipo)
            ->with('success', ucfirst($definicion['singular']).' renombrado a «'.$nombre.'».');
    }

    public function destroy(Request $request, string $tipo, int $id): RedirectResponse
    {
        $this->autorizar($request);
        $definicion = $this->definicionOFallo($tipo);
        $item = $definicion['modelo']::query()->withCount($definicion['relacion'].' as usos')->findOrFail($id);
        $nombre = (string) $item->getAttribute($definicion['campo']);

        if ($motivo = $this->catalogos->motivoProtegido($tipo, $item)) {
            return back()->with('warning', $motivo.' No se puede eliminar.');
        }

        if ($item->usos > 0) {
            return back()->with('warning', '«'.$nombre.'» está en uso por '.$item->usos.' '.$definicion['uso'].' y no se puede eliminar.');
        }

        $item->delete();

        auditar('configuracion.catalogo', 'Eliminó «'.$nombre.'» de '.mb_strtolower($definicion['plural']));

        return redirect()->route('configuracion.catalogos.index', $tipo)
            ->with('success', ucfirst($definicion['singular']).' «'.$nombre.'» eliminado.');
    }

    private function autorizar(Request $request): void
    {
        abort_unless($request->user()->puedeAdministrarSistema(), 403, 'Solo un administrador puede gestionar los catálogos.');
    }

    /**
     * @return array<string, mixed>
     */
    private function definicionOFallo(string $tipo): array
    {
        return $this->catalogos->definicion($tipo) ?? abort(404);
    }

    private function validarNombre(Request $request, string $tipo, ?int $exceptoId = null): string
    {
        $request->merge(['nombre' => trim(preg_replace('/\s+/u', ' ', (string) $request->input('nombre')))]);

        $datos = $request->validateWithBag('catalogo', [
            'nombre' => ['required', 'string', 'max:50', function (string $atributo, mixed $valor, \Closure $fallar) use ($tipo, $exceptoId): void {
                if ($this->catalogos->nombreDuplicado($tipo, (string) $valor, $exceptoId)) {
                    $fallar('Ya existe un registro con ese nombre.');
                }
            }],
        ], [
            'nombre.required' => 'Escribe un nombre.',
            'nombre.max' => 'El nombre no debe superar los 50 caracteres.',
        ]);

        return $datos['nombre'];
    }
}
