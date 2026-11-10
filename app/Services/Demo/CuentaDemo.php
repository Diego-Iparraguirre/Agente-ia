<?php

namespace App\Services\Demo;

use App\Models\User;
use App\Models\UsoAgenteDemo;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Shared demo account of the landing page and its anti-abuse limits:
 * a daily AI quota per visitor (capped per IP) and a maximum session length.
 */
class CuentaDemo
{
    public const AGENTES = [
        UsoAgenteDemo::ASISTENTE => 'Asistente de perfil',
        UsoAgenteDemo::CV => 'Lectura de CV',
        UsoAgenteDemo::LINKEDIN => 'Escaneo de LinkedIn',
    ];

    public const SESION_VISITANTE = 'demo.visitante';

    public const SESION_INICIO = 'demo.inicio';

    public function habilitada(): bool
    {
        return config('app.sitio_venta') === true && config('demo.habilitada') === true;
    }

    /**
     * Demo user, created on first use. Its password is kept in sync with the config.
     */
    public function usuario(): User
    {
        $usuario = User::query()->firstOrNew(['email' => config('demo.correo')]);

        $usuario->forceFill([
            'name' => $usuario->name ?: 'Usuario Demo',
            'rol' => User::ROL_ADMIN,
            'activo' => true,
            'es_demo' => true,
            'email_verified_at' => $usuario->email_verified_at ?? now(),
        ]);

        if (! $usuario->exists || ! Hash::check((string) config('demo.password'), (string) $usuario->password)) {
            $usuario->password = (string) config('demo.password');
        }

        $usuario->save();

        return $usuario;
    }

    /**
     * Start a new demo visit in the session: a visitor token and the start time.
     */
    public function iniciarVisita(Request $request): void
    {
        $request->session()->put(self::SESION_VISITANTE, (string) Str::uuid());
        $request->session()->put(self::SESION_INICIO, now()->getTimestamp());
    }

    public function tieneVisita(Request $request): bool
    {
        return $request->hasSession() && $request->session()->has(self::SESION_VISITANTE);
    }

    public function minutosSesion(): int
    {
        return max(1, (int) config('demo.minutos_sesion', 30));
    }

    /**
     * When the current demo visit ends.
     */
    public function finVisita(Request $request): ?Carbon
    {
        $inicio = $request->hasSession() ? $request->session()->get(self::SESION_INICIO) : null;

        return $inicio === null ? null : Carbon::createFromTimestamp((int) $inicio)->addMinutes($this->minutosSesion());
    }

    public function visitaExpirada(Request $request): bool
    {
        return $this->finVisita($request)?->lessThanOrEqualTo(now()) === true;
    }

    /**
     * Whole minutes left in the current demo visit.
     */
    public function minutosRestantes(Request $request): int
    {
        $fin = $this->finVisita($request);

        return $fin === null ? 0 : max(0, (int) ceil(now()->diffInSeconds($fin, false) / 60));
    }

    /**
     * Daily uses allowed for the agent to one visitor.
     */
    public function limite(string $agente): int
    {
        return max(0, (int) (config('demo.limite_agentes')[$agente] ?? 0));
    }

    /**
     * Daily uses allowed for the agent from one IP (several visitors can share a network).
     */
    public function limiteIp(string $agente): int
    {
        return $this->limite($agente) * max(1, (int) config('demo.multiplicador_ip', 3));
    }

    /**
     * Uses left today for the visitor of the request: the lowest of its own quota
     * and what remains for its IP, so signing in again does not reset the quota.
     */
    public function usosRestantes(Request $request, string $agente): int
    {
        $visitante = $this->visitante($request);

        $porVisitante = $visitante === null ? 0 : $this->limite($agente) - $this->usosDeHoy($agente, 'visitante', $visitante);
        $porIp = $this->limiteIp($agente) - $this->usosDeHoy($agente, 'ip', (string) $request->ip());

        return max(0, min($porVisitante, $porIp));
    }

    /**
     * Uses left today of every agent, keyed by agent.
     *
     * @return array<string, int>
     */
    public function resumenUsos(Request $request): array
    {
        $resumen = [];

        foreach (array_keys(self::AGENTES) as $agente) {
            $resumen[$agente] = $this->usosRestantes($request, $agente);
        }

        return $resumen;
    }

    public function registrarUso(Request $request, User $usuario, string $agente): void
    {
        UsoAgenteDemo::create([
            'fk_user' => $usuario->getKey(),
            'agente' => $agente,
            'visitante' => $this->visitante($request),
            'ip' => $request->ip(),
        ]);
    }

    private function visitante(Request $request): ?string
    {
        return $request->hasSession() ? $request->session()->get(self::SESION_VISITANTE) : null;
    }

    private function usosDeHoy(string $agente, string $columna, string $valor): int
    {
        return UsoAgenteDemo::query()
            ->where('agente', $agente)
            ->where($columna, $valor)
            ->where('created_at', '>=', now()->startOfDay())
            ->count();
    }
}
