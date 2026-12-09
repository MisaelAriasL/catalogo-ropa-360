<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Deportivos, Juegos de fútbol, Accesorios… */
class Categoria extends Model
{
    protected $table = 'categorias';

    protected $fillable = ['slug', 'nombre', 'composicion', 'cuidados', 'orden'];

    public function productos(): HasMany
    {
        return $this->hasMany(Producto::class);
    }
}
