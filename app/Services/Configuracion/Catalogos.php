<?php

namespace App\Services\Configuracion;

use App\Models\Departamento;
use App\Models\Modalidad;
use App\Models\Rol;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Master catalogs managed from Configuración › Catálogos.
 * Each entry knows its model, name column and the relation that counts its usage.
 */
class Catalogos
{
    /**
     * @return array<string, array{modelo: class-string<Model>, campo: string, singular: string, plural: string, relacion: string, uso: string, descripcion: string}>
     */
    public function definiciones(): array
    {
        return [
            'departamentos' => [
                'modelo' => Departamento::class,
                'campo' => 'nombre_departamento',
                'singular' => 'departamento',
                'plural' => 'Departamentos',
                'relacion' => 'requerimientos',
                'uso' => 'requerimiento(s)',
                'descripcion' => 'Áreas que solicitan personal en los requerimientos.',
            ],
            'modalidades' => [
                'modelo' => Modalidad::class,
                'campo' => 'nombre_modalidad',
                'singular' => 'modalidad',
                'plural' => 'Modalidades',
                'relacion' => 'requerimientos',
                'uso' => 'requerimiento(s)',
                'descripcion' => 'Modalidades de trabajo de los puestos (remoto, híbrido, presencial).',
            ],
            'roles' => [
                'modelo' => Rol::class,
                'campo' => 'nombre_rol',
                'singular' => 'rol de empleado',
                'plural' => 'Roles de empleado',
                'relacion' => 'empleados',
                'uso' => 'empleado(s)',
                'descripcion' => 'Cargos internos de los empleados. No confundir con los roles de acceso de los usuarios.',
            ],
        ];
    }

    /**
     * @return array{modelo: class-string<Model>, campo: string, singular: string, plural: string, relacion: string, uso: string, descripcion: string}|null
     */
    public function definicion(string $tipo): ?array
    {
        return $this->definiciones()[$tipo] ?? null;
    }

    /**
     * Items of a catalog with their usage count, alphabetically.
     */
    public function items(string $tipo): Collection
    {
        $definicion = $this->definicion($tipo);

        return $definicion['modelo']::query()
            ->withCount($definicion['relacion'].' as usos')
            ->orderBy($definicion['campo'])
            ->get();
    }

    /**
     * Reason why an item cannot be renamed / deleted because the code depends on it, or null.
     */
    public function motivoProtegido(string $tipo, Model $item): ?string
    {
        if ($tipo !== 'roles') {
            return null;
        }

        if ((int) $item->getKey() === Rol::RECLUTADOR || $item->getAttribute('nombre_rol') === Rol::COLABORADOR) {
            return 'Rol del sistema: lo usa la asignación de reclutadores o la contratación de candidatos externos.';
        }

        return null;
    }

    /**
     * Whether another item of the catalog already has this name (case-insensitive).
     */
    public function nombreDuplicado(string $tipo, string $nombre, ?int $exceptoId = null): bool
    {
        $definicion = $this->definicion($tipo);

        return $definicion['modelo']::query()
            ->whereRaw('LOWER('.$definicion['campo'].') = ?', [mb_strtolower($nombre)])
            ->when($exceptoId !== null, fn ($query) => $query->whereKeyNot($exceptoId))
            ->exists();
    }
}
