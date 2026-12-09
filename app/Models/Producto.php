<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Una prenda del catálogo. */
class Producto extends Model
{
    protected $table = 'productos';

    protected $fillable = [
        'slug', 'nombre', 'precio', 'categoria_id', 'genero', 'nuevo', 'visible', 'orden',
        'descripcion', 'composicion', 'cuidados', 'frames', 'frames_formato',
    ];

    protected function casts(): array
    {
        return [
            'precio' => 'decimal:2',
            'nuevo' => 'boolean',
            'visible' => 'boolean',
            'orden' => 'integer',
            'frames' => 'integer',
        ];
    }

    /** Para las rutas /prenda/{slug} (etapa 2). */
    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /** Precio para mostrar: "300" o "275,50" (con decimales solo si los tiene). */
    public function precioTexto(): string
    {
        $precio = (float) $this->precio;
        $decimales = fmod($precio, 1.0) == 0.0 ? 0 : 2;

        return number_format($precio, $decimales, ',', '.');
    }

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(Categoria::class);
    }

    public function tallas(): HasMany
    {
        return $this->hasMany(ProductoTalla::class)->orderBy('orden');
    }

    public function fotos(): HasMany
    {
        return $this->hasMany(FotoProducto::class);
    }

    public function giros(): HasMany
    {
        return $this->hasMany(Giro::class);
    }

    /**
     * Los giros publicados: son los que ven los compradores.
     * (Se mira solo "publicado": aunque se esté procesando un video nuevo, el publicado sigue visible.)
     */
    public function girosPublicados(): HasMany
    {
        return $this->giros()->where('publicado', true);
    }

    /** Prendas que se muestran en la página pública, en el orden elegido por la tienda. */
    public function scopeVisibles(Builder $query): Builder
    {
        return $query->where('visible', true)->orderBy('orden')->orderBy('id');
    }
}
