<?php

namespace App\Http\Controllers\Configuracion;

use App\Http\Controllers\Controller;
use App\Models\Auditoria;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Configuración › Auditoría: read-only, append-only activity log. Admin only.
 */
class AuditoriaController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->puedeAdministrarSistema(), 403, 'Solo un administrador puede ver la auditoría.');

        $busqueda = mb_substr(trim((string) $request->query('q')), 0, 100);
        $categoria = array_key_exists((string) $request->query('categoria'), Auditoria::CATEGORIAS) ? (string) $request->query('categoria') : null;
        $fecha = fn (string $clave): ?string => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->query($clave)) ? (string) $request->query($clave) : null;
        $desde = $fecha('desde');
        $hasta = $fecha('hasta');

        $registros = Auditoria::query()
            ->with('user:id,name,email')
            ->when($busqueda !== '', function (Builder $query) use ($busqueda): void {
                foreach (preg_split('/\s+/u', $busqueda) ?: [] as $palabra) {
                    $patron = '%'.addcslashes($palabra, '%_\\').'%';
                    $query->where(fn (Builder $q) => $q
                        ->where('descripcion', 'like', $patron)
                        ->orWhereHas('user', fn (Builder $u) => $u->where('name', 'like', $patron)->orWhere('email', 'like', $patron)));
                }
            })
            ->when($categoria !== null, fn (Builder $query) => $query->where('accion', 'like', $categoria.'.%'))
            ->when($desde !== null, fn (Builder $query) => $query->whereDate('created_at', '>=', $desde))
            ->when($hasta !== null, fn (Builder $query) => $query->whereDate('created_at', '<=', $hasta))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('configuracion.auditoria', [
            'registros' => $registros,
            'busqueda' => $busqueda,
            'categoria' => $categoria,
            'desde' => $desde,
            'hasta' => $hasta,
            'hayFiltros' => $busqueda !== '' || $categoria !== null || $desde !== null || $hasta !== null,
        ]);
    }
}
