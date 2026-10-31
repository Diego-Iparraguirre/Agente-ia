<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OrigenCandidato extends Model
{
    public const INTERNO = 'Interno';

    public const CV = 'CV';

    public const LINKEDIN = 'LinkedIn';

    protected $table = 'origen_candidato';

    protected $fillable = ['nombre_origen', 'nombre'];

    public $timestamps = false;

    /**
     * Alias the origin name with the short attribute used by the spec.
     */
    protected function nombre(): Attribute
    {
        return Attribute::make(
            get: fn (): ?string => $this->nombre_origen,
            set: function (string $valor): array {
                return ['nombre_origen' => $valor];
            },
        );
    }

    public function postulaciones(): HasMany
    {
        return $this->hasMany(Postulacion::class, 'fk_origen');
    }

    /**
     * Resolve the identifier of a candidate origin, creating it when missing.
     */
    public static function idPorNombre(string $nombre): int
    {
        return (int) self::query()
            ->firstOrCreate(['nombre_origen' => $nombre])
            ->getKey();
    }
}
