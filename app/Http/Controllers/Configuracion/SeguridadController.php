<?php

namespace App\Http\Controllers\Configuracion;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Configuracion\Ajustes;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Configuración › Seguridad y sesiones: session lifetime and active sessions
 * (stored by the database session driver), which can be closed. Admin only.
 */
class SeguridadController extends Controller
{
    public const CLAVE_DURACION = 'sesion.duracion_minutos';

    public const DURACION_MINIMA = 15;

    public const DURACION_MAXIMA = 1440;

    public function __construct(private readonly Ajustes $ajustes) {}

    public function index(Request $request): View
    {
        $this->autorizar($request);

        return view('configuracion.seguridad', [
            'duracion' => (int) config('session.lifetime'),
            'duracionOriginal' => (int) $this->ajustes->valorOriginal(self::CLAVE_DURACION),
            'duracionPersonalizada' => $this->ajustes->definido(self::CLAVE_DURACION),
            'sesiones' => $this->sesionesActivas($request),
            'usaBaseDeDatos' => config('session.driver') === 'database',
            'minimo' => self::DURACION_MINIMA,
            'maximo' => self::DURACION_MAXIMA,
        ]);
    }

    public function actualizarDuracion(Request $request): RedirectResponse
    {
        $this->autorizar($request);

        $datos = $request->validate([
            'duracion' => ['required', 'integer', 'min:'.self::DURACION_MINIMA, 'max:'.self::DURACION_MAXIMA],
        ], [
            'duracion.min' => 'La duración mínima es de '.self::DURACION_MINIMA.' minutos.',
            'duracion.max' => 'La duración máxima es de '.self::DURACION_MAXIMA.' minutos (24 horas).',
        ]);

        $this->ajustes->guardar(self::CLAVE_DURACION, $datos['duracion']);

        auditar('configuracion.seguridad', 'Cambió la duración de las sesiones inactivas a '.$datos['duracion'].' minutos');

        return back()->with('success', 'Las sesiones inactivas se cerrarán después de '.$datos['duracion'].' minutos.');
    }

    public function cerrarSesion(Request $request, string $sesion): RedirectResponse
    {
        $this->autorizar($request);

        if ($sesion === $request->session()->getId()) {
            return back()->with('warning', 'Esta es tu sesión actual. Usa "Cerrar sesión" del menú para salir.');
        }

        $registro = DB::table('sessions')->where('id', $sesion)->first();

        if (! $registro) {
            return back()->with('warning', 'La sesión ya no existe.');
        }

        DB::table('sessions')->where('id', $sesion)->delete();

        $usuario = $registro->user_id ? User::query()->find($registro->user_id) : null;
        auditar('acceso.sesion_cerrada', 'Cerró una sesión de '.($usuario?->nombreVisible() ?? 'un usuario').' (IP '.($registro->ip_address ?? 'desconocida').')', $usuario);

        return back()->with('success', 'Sesión cerrada. El usuario deberá iniciar sesión nuevamente.');
    }

    public function cerrarOtras(Request $request): RedirectResponse
    {
        $this->autorizar($request);

        $cerradas = DB::table('sessions')
            ->whereNotNull('user_id')
            ->where('id', '!=', $request->session()->getId())
            ->delete();

        if ($cerradas > 0) {
            auditar('acceso.sesion_cerrada', 'Cerró todas las demás sesiones activas ('.$cerradas.')');
        }

        return back()->with($cerradas > 0 ? 'success' : 'warning', $cerradas > 0
            ? $cerradas.' sesión(es) cerrada(s). Solo queda abierta la tuya.'
            : 'No había otras sesiones abiertas.');
    }

    /**
     * Signed-in sessions that have not expired yet.
     */
    private function sesionesActivas(Request $request): Collection
    {
        $limite = now()->subMinutes((int) config('session.lifetime'))->timestamp;
        $actual = $request->session()->getId();

        $sesiones = DB::table('sessions')
            ->whereNotNull('user_id')
            ->where('last_activity', '>=', $limite)
            ->orderByDesc('last_activity')
            ->get(['id', 'user_id', 'ip_address', 'user_agent', 'last_activity']);

        $usuarios = User::query()->whereIn('id', $sesiones->pluck('user_id'))->get(['id', 'name', 'email', 'rol'])->keyBy('id');

        return $sesiones->map(fn (object $sesion): array => [
            'id' => $sesion->id,
            'usuario' => $usuarios->get($sesion->user_id),
            'ip' => $sesion->ip_address,
            'dispositivo' => self::describirDispositivo($sesion->user_agent),
            'ultima_actividad' => Carbon::createFromTimestamp($sesion->last_activity),
            'actual' => $sesion->id === $actual,
        ]);
    }

    /**
     * Human readable browser and operating system from a user agent.
     */
    public static function describirDispositivo(?string $agente): string
    {
        if (! $agente) {
            return 'Dispositivo desconocido';
        }

        $navegador = match (true) {
            str_contains($agente, 'Edg/') => 'Edge',
            str_contains($agente, 'OPR/') || str_contains($agente, 'Opera') => 'Opera',
            str_contains($agente, 'Firefox/') => 'Firefox',
            str_contains($agente, 'Chrome/') => 'Chrome',
            str_contains($agente, 'Safari/') => 'Safari',
            default => 'Navegador desconocido',
        };

        $sistema = match (true) {
            str_contains($agente, 'Android') => 'Android',
            str_contains($agente, 'iPhone') || str_contains($agente, 'iPad') => 'iOS',
            str_contains($agente, 'Windows') => 'Windows',
            str_contains($agente, 'Mac OS X') || str_contains($agente, 'Macintosh') => 'macOS',
            str_contains($agente, 'Linux') => 'Linux',
            default => 'sistema desconocido',
        };

        return $navegador.' en '.$sistema;
    }

    private function autorizar(Request $request): void
    {
        abort_unless($request->user()->puedeAdministrarSistema(), 403, 'Solo un administrador puede gestionar la seguridad.');
    }
}
