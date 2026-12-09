<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductoTalla extends Model
{
    protected $table = 'producto_tallas';

    public $timestamps = false;

    protected $fillable = ['producto_id', 'talla', 'orden'];

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class);
    }
}
