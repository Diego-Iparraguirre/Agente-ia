<?php

namespace App\Http\Controllers\Configuracion;

use App\Http\Controllers\Controller;
use App\Http\Requests\Configuracion\CambiarRolRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Configuración › Usuarios y permisos: list accounts (without sensitive data),
 * change their role and enable / disable their access. Admin only.
 */
class UsuarioController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->puedeGestionarUsuarios(), 403, 'Solo un administrador puede gestionar usuarios.');

        $busqueda = mb_substr(trim((string) $request->query('q')), 0, 100);
        $rol = in_array($request->query('rol'), array_keys(User::ROLES), true) ? (string) $request->query('rol') : null;
        $estado = in_array($request->query('estado'), ['activo', 'inactivo'], true) ? (string) $request->query('estado') : 'todos';

        $usuarios = User::query()
            // Only non-sensitive columns: never password or remember_token.
            ->select(['id', 'name', 'email', 'rol', 'activo', 'email_verified_at', 'created_at'])
            ->addSelect(['ultimo_acceso' => DB::table('sessions')
                ->selectRaw('MAX(last_activity)')
                ->whereColumn('sessions.user_id', 'users.id')])
            ->when($busqueda !== '', function (Builder $query) use ($busqueda): void {
                foreach (preg_split('/\s+/u', $busqueda) ?: [] as $palabra) {
                    $patron = '%'.addcslashes($palabra, '%_\\').'%';
                    $query->where(fn (Builder $q) => $q->where('name', 'like', $patron)->orWhere('email', 'like', $patron));
                }
            })
            ->when($rol !== null, fn (Builder $query) => $query->where('rol', $rol))
            ->when($estado !== 'todos', fn (Builder $query) => $query->where('activo', $estado === 'activo'))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('configuracion.usuarios', [
            'usuarios' => $usuarios,
            'busqueda' => $busqueda,
            'rolSeleccionado' => $rol,
            'estado' => $estado,
            'matriz' => User::matrizPermisos(),
            'hayFiltros' => $busqueda !== '' || $rol !== null || $estado !== 'todos',
        ]);
    }

    public function cambiarRol(CambiarRolRequest $request, User $usuario): RedirectResponse
    {
        $nuevoRol = (string) $request->validated('rol');

        $aviso = DB::transaction(function () use ($request, $usuario, $nuevoRol): ?string {
            $usuario = User::query()->lockForUpdate()->findOrFail($usuario->getKey());

            if ($usuario->is($request->user())) {
                return 'No puedes cambiar tu propio rol.';
            }

            if ($usuario->esAdmin() && $nuevoRol !== User::ROL_ADMIN && $this->esUltimoAdminActivo($usuario)) {
                return 'Debe quedar al menos un administrador activo.';
            }

            $usuario->forceFill(['rol' => $nuevoRol])->save();

            return null;
        });

        if ($aviso) {
            return back()->with('warning', $aviso);
        }

        auditar('usuario.rol', 'Cambió el rol de '.$usuario->nombreVisible().' a '.User::ROLES[$nuevoRol], $usuario);

        return back()->with('success', 'Rol de '.$usuario->nombreVisible().' actualizado a '.User::ROLES[$nuevoRol].'.');
    }

    public function cambiarEstado(Request $request, User $usuario): RedirectResponse
    {
        abort_unless($request->user()->puedeGestionarUsuarios(), 403, 'Solo un administrador puede gestionar usuarios.');

        $resultado = DB::transaction(function () use ($request, $usuario): array {
            $usuario = User::query()->lockForUpdate()->findOrFail($usuario->getKey());

            if ($usuario->is($request->user())) {
                return ['warning', 'No puedes deshabilitar tu propia cuenta.'];
            }

            if ($usuario->estaActivo() && $usuario->esAdmin() && $this->esUltimoAdminActivo($usuario)) {
                return ['warning', 'Debe quedar al menos un administrador activo.'];
            }

            $activar = ! $usuario->estaActivo();
            $usuario->forceFill(['activo' => $activar])->save();

            auditar(
                $activar ? 'usuario.habilitado' : 'usuario.deshabilitado',
                ($activar ? 'Habilitó' : 'Deshabilitó').' el acceso de '.$usuario->nombreVisible(),
                $usuario
            );

            if (! $activar) {
                // Close the open sessions of the disabled account right away.
                DB::table('sessions')->where('user_id', $usuario->getKey())->delete();
            }

            return ['success', $activar
                ? 'Acceso de '.$usuario->nombreVisible().' habilitado.'
                : 'Acceso de '.$usuario->nombreVisible().' deshabilitado. Sus sesiones abiertas se cerraron.'];
        });

        return back()->with($resultado[0], $resultado[1]);
    }

    private function esUltimoAdminActivo(User $usuario): bool
    {
        return ! User::query()
            ->where('rol', User::ROL_ADMIN)
            ->where('activo', true)
            ->whereKeyNot($usuario->getKey())
            ->exists();
    }
}
