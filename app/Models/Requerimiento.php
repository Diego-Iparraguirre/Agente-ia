<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Requerimiento extends Model
{
    protected $table = 'requerimiento';

    protected $fillable = [
        'titulo',
        'fecha_limite',
        'ruta_documento',
        'fk_empleado',
        'detalles',
        'estado',
        'completado_at',
        'finalizado_at',
        'cantidad_vacantes',
        'fk_departamento',
        'fk_modalidad',
    ];

    protected $casts = [
        'fecha_limite' => 'date',
        'detalles' => 'array',
        'cantidad_vacantes' => 'integer',
        'completado_at' => 'datetime',
        'finalizado_at' => 'datetime',
    ];

    /**
     * The cycle ended and the staff is no longer needed (pipeline closed for good).
     */
    public const ESTADO_FINALIZADO = 'finalizado';

    public $timestamps = false;

    public function empleado(): BelongsTo
    {
        return $this->belongsTo(Empleado::class, 'fk_empleado');
    }

    public function departamento(): BelongsTo
    {
        return $this->belongsTo(Departamento::class, 'fk_departamento');
    }

    public function modalidad(): BelongsTo
    {
        return $this->belongsTo(Modalidad::class, 'fk_modalidad');
    }

    public function postulaciones(): HasMany
    {
        return $this->hasMany(Postulacion::class, 'fk_requerimiento');
    }

    public function postulacionesContratadas(): HasMany
    {
        return $this->hasMany(Postulacion::class, 'fk_requerimiento')
            ->where('estado', Postulacion::ESTADO_CONTRATADO);
    }

    public function escaneosLinkedin(): HasMany
    {
        return $this->hasMany(EscaneoLinkedin::class, 'fk_requerimiento');
    }

    public function firmas(): HasMany
    {
        return $this->hasMany(FirmaRequerimiento::class, 'fk_requerimiento');
    }

    /**
     * Determine whether the requirement has been signed or left the draft state.
     */
    public function estaFirmado(): bool
    {
        if ($this->estado !== 'pendiente') {
            return true;
        }

        return $this->relationLoaded('firmas')
            ? $this->firmas->isNotEmpty()
            : $this->firmas()->exists();
    }

    /**
     * Determine whether every available vacancy has been covered.
     */
    public function estaCompleto(): bool
    {
        return $this->estado === 'completo';
    }

    public function estaFinalizado(): bool
    {
        return $this->estado === self::ESTADO_FINALIZADO;
    }

    /**
     * Whether it can be finalized by hand: signed (recruiting) or complete.
     */
    public function puedeFinalizarse(): bool
    {
        return in_array($this->estado, ['firmado', 'completo'], true);
    }

    /**
     * Warning message when the recruitment pipeline is closed, or null when it is open.
     * The pipeline only accepts changes while the requirement is signed and has open vacancies.
     */
    public function avisoPipelineCerrado(): ?string
    {
        return match ($this->estado) {
            'firmado' => null,
            'completo' => 'El requerimiento ya cubrió todas sus vacantes. El proceso de postulación está cerrado.',
            self::ESTADO_FINALIZADO => 'El requerimiento fue finalizado: ya no se necesita personal. El proceso de postulación está cerrado.',
            default => 'El requerimiento aún no está firmado. Debe aprobarse y firmarse antes de registrar postulaciones.',
        };
    }

    /**
     * Technical skills defined in the requirement profile.
     *
     * @return list<string>
     */
    public function habilidadesTecnicas(): array
    {
        return $this->normalizarHabilidades(data_get($this->detalles, 'habilidades_tecnicas', []));
    }

    /**
     * Soft skills defined in the requirement profile.
     *
     * @return list<string>
     */
    public function habilidadesBlandas(): array
    {
        return $this->normalizarHabilidades(data_get($this->detalles, 'habilidades_blandas', []));
    }

    /**
     * @return list<string>
     */
    private function normalizarHabilidades(mixed $habilidades): array
    {
        if (is_string($habilidades)) {
            $habilidades = explode(',', $habilidades);
        }

        if (! is_array($habilidades)) {
            return [];
        }

        return collect($habilidades)
            ->filter(fn (mixed $habilidad): bool => is_string($habilidad) && trim($habilidad) !== '')
            ->map(fn (string $habilidad): string => trim($habilidad))
            ->unique()
            ->values()
            ->all();
    }
}
