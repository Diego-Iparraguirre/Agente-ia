<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Postulacion extends Model
{
    public const ESTADO_INICIAL = 'inicial';

    public const ESTADO_EVALUADO = 'evaluado';

    public const ESTADO_CONTRATADO = 'contratado';

    /**
     * Hire that ended (end of contract, resignation, ...). Kept as history.
     */
    public const ESTADO_LIBERADO = 'liberado';

    /**
     * Release reasons: key => label.
     *
     * @var array<string, string>
     */
    public const MOTIVOS_LIBERACION = [
        'fin_contrato' => 'Fin de contrato',
        'no_renovacion' => 'No renovación',
        'requerimiento_finalizado' => 'Requerimiento finalizado',
        'renuncia' => 'Renuncia',
        'despido' => 'Despido',
        'otro' => 'Otro motivo',
    ];

    protected $table = 'postulacion';

    protected $attributes = [
        'estado' => self::ESTADO_INICIAL,
    ];

    protected $fillable = [
        'fk_persona',
        'fk_candidato',
        'fk_requerimiento',
        'fk_origen',
        'enlace_perfil',
        'doc_solicitud',
        'fec_postulacion',
        'estado',
        'contratado_at',
        'fin_contrato',
        'liberado_at',
        'motivo_liberacion',
        'observacion_liberacion',
    ];

    protected $casts = [
        'fec_postulacion' => 'date',
        'contratado_at' => 'datetime',
        'fin_contrato' => 'date',
        'liberado_at' => 'date',
    ];

    /**
     * Assign the application date automatically when it is not provided, and the hire
     * date whenever an application becomes hired.
     */
    protected static function booted(): void
    {
        static::creating(function (Postulacion $postulacion): void {
            $postulacion->fec_postulacion ??= now()->toDateString();
        });

        static::saving(function (Postulacion $postulacion): void {
            if ($postulacion->estado === self::ESTADO_CONTRATADO && $postulacion->contratado_at === null) {
                $postulacion->contratado_at = now();
            }
        });
    }

    public function persona(): BelongsTo
    {
        return $this->belongsTo(Persona::class, 'fk_persona');
    }

    /**
     * External candidate (CV / LinkedIn) of the application, if any.
     */
    public function candidato(): BelongsTo
    {
        return $this->belongsTo(CandidatoExterno::class, 'fk_candidato');
    }

    public function esExterna(): bool
    {
        return $this->fk_candidato !== null;
    }

    /**
     * The applicant: the person (internal, or external already hired) or the external candidate.
     * Views must read applicant data through this method.
     */
    public function postulante(): Persona|CandidatoExterno|null
    {
        return $this->persona ?? $this->candidato;
    }

    public function requerimiento(): BelongsTo
    {
        return $this->belongsTo(Requerimiento::class, 'fk_requerimiento');
    }

    public function origen(): BelongsTo
    {
        return $this->belongsTo(OrigenCandidato::class, 'fk_origen');
    }

    public function estaEvaluada(): bool
    {
        return $this->estado === self::ESTADO_EVALUADO;
    }

    public function estaContratada(): bool
    {
        return $this->estado === self::ESTADO_CONTRATADO;
    }

    public function estaLiberada(): bool
    {
        return $this->estado === self::ESTADO_LIBERADO;
    }

    public function motivoLiberacionEtiqueta(): ?string
    {
        return $this->motivo_liberacion ? (self::MOTIVOS_LIBERACION[$this->motivo_liberacion] ?? $this->motivo_liberacion) : null;
    }

    /**
     * Days until the agreed contract end (negative when it already passed), or null without end date.
     */
    public function diasParaFinContrato(): ?int
    {
        return $this->fin_contrato ? (int) today()->diffInDays($this->fin_contrato, false) : null;
    }

    /**
     * Determine whether the candidate is part of the visible selection panel.
     */
    public function scopeEnEvaluacion($query)
    {
        return $query->whereIn('estado', [self::ESTADO_EVALUADO, self::ESTADO_CONTRATADO]);
    }
}
