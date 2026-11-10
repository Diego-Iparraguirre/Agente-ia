<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One AI agent use made from the demo account (append only).
 */
class UsoAgenteDemo extends Model
{
    public const ASISTENTE = 'asistente';

    public const CV = 'cv';

    public const LINKEDIN = 'linkedin';

    public const UPDATED_AT = null;

    protected $table = 'uso_agente_demo';

    protected $fillable = [
        'fk_user',
        'agente',
        'visitante',
        'ip',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'fk_user');
    }
}
