<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Postulacion extends Model
{
    protected $table = 'postulacion';

    protected $fillable = [
        'fk_persona',
        'fk_requerimiento',
        'fk_origen',
        'enlace_perfil',
        'doc_solicitud',
        'estado',
    ];

    public function persona(): BelongsTo
    {
        return $this->belongsTo(Persona::class, 'fk_persona');
    }

    public function requerimiento(): BelongsTo
    {
        return $this->belongsTo(Requerimiento::class, 'fk_requerimiento');
    }

    public function origen(): BelongsTo
    {
        return $this->belongsTo(OrigenCandidato::class, 'fk_origen');
    }
}
