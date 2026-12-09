<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Foto de la prenda sola (frente o espalda): la original que subió la tienda y la procesada sin fondo. */
class FotoProducto extends Model
{
    protected $table = 'fotos_producto';

    public const LADO_FRENTE = 'frente';
    public const LADO_ESPALDA = 'espalda';

    protected $fillable = ['producto_id', 'lado', 'ruta_original', 'ruta', 'estado', 'error'];

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class);
    }
}
