<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActaContratacion extends Model
{
    protected $table = 'acta_contratacion';

    protected $fillable = [
        'fk_requerimiento',
        'fk_user',
        'hash',
        'hash_archivo',
        'ruta_documento',
        'ip_origen',
        'contratados',
    ];

    /**
     * `contratados`: copy of the hired people when the act was issued (name, e-mail,
     * phone, source), so later releases never change a signed act.
     */
    protected $casts = [
        'contratados' => 'array',
    ];

    public function requerimiento(): BelongsTo
    {
        return $this->belongsTo(Requerimiento::class, 'fk_requerimiento');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'fk_user');
    }

    /**
     * Public verification code embedded in the QR of the closing act.
     */
    protected function codigoHash(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->hash);
    }
}
