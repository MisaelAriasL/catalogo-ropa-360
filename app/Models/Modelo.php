<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Un maniquí fijo del sistema (ej. "hombre-03"), con su foto de frente y espalda en ropa gris.
 * Ojo: "Modelo" es la persona/maniquí del catálogo, no un "modelo de Eloquent".
 */
class Modelo extends Model
{
    protected $table = 'modelos';

    // La clave es un texto ("hombre-03"), no un número autoincremental.
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = ['id', 'nombre', 'genero', 'foto_frente', 'foto_espalda', 'activo', 'orden'];

    protected function casts(): array
    {
        return ['activo' => 'boolean'];
    }

    public function giros(): HasMany
    {
        return $this->hasMany(Giro::class);
    }
}
