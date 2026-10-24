<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class FirmaRequerimiento extends Model
{
    protected $table = 'firma_requerimiento';

    protected $fillable = [
        'fk_requerimiento',
        'fk_user',
        'hash',
        'hash_archivo',
        'ip_origen',
    ];

    /**
     * Alias the signature timestamp with the name used by the functional spec.
     */
    protected function fecFirma(): Attribute
    {
        return Attribute::get(fn (): ?Carbon => $this->created_at);
    }

    /**
     * Public verification code used by the QR and the verification route.
     */
    protected function codigoHash(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->hash);
    }

    public function requerimiento(): BelongsTo
    {
        return $this->belongsTo(Requerimiento::class, 'fk_requerimiento');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'fk_user');
    }
}
