<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Append-only audit entry. Actions use the "categoria.evento" format,
 * for example "requerimiento.firmado" or "acceso.inicio".
 */
class Auditoria extends Model
{
    public const UPDATED_AT = null;

    /**
     * Categories (action prefix => label) shown in Configuración › Auditoría.
     *
     * @var array<string, string>
     */
    public const CATEGORIAS = [
        'acceso' => 'Accesos',
        'requerimiento' => 'Requerimientos',
        'postulacion' => 'Postulaciones',
        'plan' => 'Planes y pagos',
        'usuario' => 'Usuarios',
        'configuracion' => 'Configuración',
        'datos' => 'Retención de datos',
        'contacto' => 'Solicitudes de contacto',
    ];

    protected $table = 'auditoria';

    protected $fillable = [
        'fk_user',
        'accion',
        'descripcion',
        'entidad',
        'entidad_id',
        'ip',
        'user_agent',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'fk_user');
    }

    public function categoria(): string
    {
        return strtok($this->accion, '.') ?: $this->accion;
    }

    public function categoriaEtiqueta(): string
    {
        return self::CATEGORIAS[$this->categoria()] ?? ucfirst($this->categoria());
    }
}
