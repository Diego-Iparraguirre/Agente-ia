<?php

namespace App\Services\Configuracion;

use App\Models\Ajuste;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * System settings stored in the `ajuste` table. Settings mapped to a config key
 * override it at boot; clearing a setting falls back to the .env value.
 */
class Ajustes
{
    private const CACHE = 'ajustes.sistema';

    /**
     * Setting key => config key it overrides.
     *
     * @var array<string, string>
     */
    public const CONFIG = [
        'n8n.requerimientos_webhook_url' => 'services.n8n.requerimientos_webhook_url',
        'n8n.postulaciones_cv_webhook_url' => 'services.n8n.postulaciones_cv_webhook_url',
        'n8n.postulaciones_linkedin_webhook_url' => 'services.n8n.postulaciones_linkedin_webhook_url',
        'n8n.postulaciones_linkedin_timeout' => 'services.n8n.postulaciones_linkedin_timeout',
        'sesion.duracion_minutos' => 'session.lifetime',
    ];

    /**
     * Config values before applying the settings (the .env fallback).
     *
     * @var array<string, mixed>
     */
    private array $originales = [];

    /**
     * Apply the stored settings over the configuration (called at boot).
     */
    public function aplicar(): void
    {
        // Capture the .env values once (null is a valid "not configured" value).
        foreach (self::CONFIG as $clave => $configuracion) {
            if (! array_key_exists($clave, $this->originales)) {
                $this->originales[$clave] = config($configuracion);
            }
        }

        foreach ($this->todos() as $clave => $valor) {
            if (isset(self::CONFIG[$clave]) && $valor !== null && $valor !== '') {
                config([self::CONFIG[$clave] => is_numeric($valor) && ! str_contains($valor, '.') ? (int) $valor : $valor]);
            }
        }
    }

    public function obtener(string $clave, mixed $porDefecto = null): mixed
    {
        return $this->todos()[$clave] ?? $porDefecto;
    }

    /**
     * Whether the setting is stored in the database (overriding the .env value).
     */
    public function definido(string $clave): bool
    {
        return array_key_exists($clave, $this->todos());
    }

    /**
     * Value coming from .env / config files, ignoring the stored setting.
     */
    public function valorOriginal(string $clave): mixed
    {
        if (array_key_exists($clave, $this->originales)) {
            return $this->originales[$clave];
        }

        return isset(self::CONFIG[$clave]) && ! $this->definido($clave) ? config(self::CONFIG[$clave]) : null;
    }

    /**
     * Store a setting; null or an empty string removes it (back to the .env value).
     */
    public function guardar(string $clave, mixed $valor): void
    {
        if ($valor === null || $valor === '') {
            Ajuste::query()->whereKey($clave)->delete();

            if (isset(self::CONFIG[$clave])) {
                config([self::CONFIG[$clave] => $this->valorOriginal($clave)]);
            }
        } else {
            Ajuste::query()->updateOrCreate(['clave' => $clave], ['valor' => (string) $valor]);

            if (isset(self::CONFIG[$clave])) {
                config([self::CONFIG[$clave] => is_numeric($valor) && ! str_contains((string) $valor, '.') ? (int) $valor : $valor]);
            }
        }

        Cache::forget(self::CACHE);
    }

    /**
     * @return array<string, ?string>
     */
    private function todos(): array
    {
        try {
            return Cache::rememberForever(self::CACHE, fn (): array => Ajuste::query()->pluck('valor', 'clave')->all());
        } catch (Throwable) {
            // Table not migrated yet (fresh install): no overrides.
            return [];
        }
    }
}
