<?php

namespace App\Support;

use App\Models\Ajuste;
use App\Models\Categoria;
use App\Models\FotoProducto;
use App\Models\Giro;
use App\Models\Modelo;
use App\Models\Producto;
use Illuminate\Support\Collection;

/**
 * Arma los datos del catálogo público con LA MISMA FORMA que tenían js/data.js y js/modelos.js,
 * para que main.js funcione sin cambios de lógica:
 *
 *   window.TIENDA     marca, moneda, whatsapp, redes, tema, botonColor
 *   window.DATOS      lista de prendas (id, slug, nombre, categoria, precio, front, back, giros…)
 *   window.MODELOS    los maniquíes (id, nombre, genero, frente, espalda)
 *   window.CATEGORIAS { slug: nombre }
 *   window.RUTAS      direcciones del sitio (archivos, inicio, prenda)
 *
 * Si $conEditar es true (la tienda tiene la sesión iniciada), cada prenda lleva "editar"
 * con la dirección de su formulario en el panel. A los compradores nunca les llega.
 */
class Catalogo
{
    public function __construct(private readonly bool $conEditar = false) {}

    public function tienda(): array
    {
        $a = Ajuste::todos();

        return [
            'marca' => $a['marca'],
            'lema' => $a['lema'],
            'tema' => $this->tema(),
            // El botón COLOR solo lo ve quien inició sesión; lo que elige vale para toda la tienda.
            'botonColor' => $this->conEditar,
            'moneda' => $a['moneda'],
            'whatsapp' => preg_replace('/\D/', '', (string) $a['whatsapp']),
            'instagram' => $a['instagram'],
            'tiktok' => $a['tiktok'],
        ];
    }

    /** Tema de color con que abre la página (si el guardado no es válido, el primero). */
    public function tema(): string
    {
        $temas = config('tienda.temas');
        $tema = Ajuste::valor('tema');

        return in_array($tema, $temas, true) ? $tema : $temas[0];
    }

    public function rutas(): array
    {
        $rutas = [
            'archivos' => asset('storage').'/',
            'inicio' => route('inicio'),
            'prenda' => url('prenda').'/',
        ];

        // Con sesión: dónde guardar el color elegido con el botón COLOR.
        if ($this->conEditar) {
            $rutas['guardarTema'] = route('panel.tema');
        }

        return $rutas;
    }

    /** @return Collection<int, Categoria> categorías en orden, con la cantidad de prendas visibles */
    public function categorias(): Collection
    {
        return Categoria::query()
            ->withCount(['productos' => fn ($q) => $q->where('visible', true)])
            ->orderBy('orden')
            ->get();
    }

    public function categoriasParaJs(): array
    {
        return $this->categorias()->pluck('nombre', 'slug')->all();
    }

    public function modelos(): array
    {
        return Modelo::query()->where('activo', true)->orderBy('orden')->get()
            ->map(fn (Modelo $m) => [
                'id' => $m->id,
                'nombre' => $m->nombre,
                'genero' => $m->genero,
                'frente' => $this->archivo($m->foto_frente),
                'espalda' => $this->archivo($m->foto_espalda),
            ])->all();
    }

    /**
     * Prendas visibles, en el orden de la tienda.
     * $ademas: una prenda oculta que la tienda está mirando (vista previa), para que main.js la encuentre.
     */
    public function productos(?Producto $ademas = null): array
    {
        $productos = Producto::visibles()
            ->with(['categoria', 'tallas', 'fotos', 'girosPublicados'])
            ->get();

        if ($ademas && ! $productos->contains('id', $ademas->id)) {
            $productos->push($ademas->load(['categoria', 'tallas', 'fotos', 'girosPublicados']));
        }

        $datos = $productos->map(fn (Producto $p) => $this->producto($p));

        // Regla del catálogo: "mostrar solo prendas con modelo" oculta las que solo se verían en ropa gris.
        if (Ajuste::valor('solo_con_modelo') === '1') {
            $datos = $datos->filter(fn (array $p) => $p['enModelos'] || $p['frames'] > 0 || ($ademas && $p['id'] === $ademas->id));
        }

        return $datos->values()->all();
    }

    private function producto(Producto $p): array
    {
        // Se usa la última foto ya procesada (si están procesando una nueva, se sigue viendo la anterior).
        $fotos = $p->fotos->whereNotNull('ruta')->keyBy('lado');
        $frente = $fotos->get(FotoProducto::LADO_FRENTE)?->ruta;
        $espalda = $fotos->get(FotoProducto::LADO_ESPALDA)?->ruta;
        $giros = $p->girosPublicados->sortBy('grupo')->values();
        $version = $giros->max('publicado_en')?->timestamp;
        $conVersion = fn (string $url) => $version ? "{$url}?v={$version}" : $url;

        $datos = [
            'id' => $p->id,
            'slug' => $p->slug,
            'nombre' => $p->nombre,
            'categoria' => $p->categoria->slug,
            'precio' => (float) $p->precio,
            'genero' => $p->genero,
            'nuevo' => $p->nuevo,
            // Como en data.js: sin foto de espalda, "back" repite la de frente.
            'front' => $frente ? $this->archivo($frente) : '',
            'back' => $this->archivo($espalda ?? $frente ?? ''),
            'frames' => $p->frames,
            'framesFormato' => $p->frames_formato,
            'tallas' => $p->tallas->pluck('talla')->all(),
            'descripcion' => (string) $p->descripcion,
            'composicion' => (string) $p->composicion,
            'cuidados' => (string) $p->cuidados,
            // Modelos con foto de frente/espalda con la prenda puesta, y con giro 360° (los de sus videos)
            'enModelos' => $giros->pluck('carpeta')->all(),
            'giros' => $giros->where('cantidad_fotos', '>', 0)->pluck('carpeta')->values()->all(),
        ];

        // Los modelos PROPIOS de la prenda: la persona de cada video publicado (uno por grupo).
        // main.js los usa en vez de los 10 modelos fijos (esos quedan para las prendas sin video).
        if ($giros->isNotEmpty()) {
            $datos['modelosPropios'] = $giros->map(fn (Giro $g) => [
                'id' => $g->carpeta,
                'nombre' => ucfirst($g->grupo),
                'genero' => $g->grupo,
                'frente' => $conVersion($this->archivo($g->fotoPublicada('frente'))),
                'espalda' => $conVersion($this->archivo($g->fotoPublicada('espalda'))),
            ])->all();
        }

        // "Versión" de los giros: cambia al publicar uno nuevo, así el navegador no muestra fotos viejas guardadas.
        if ($version) {
            $datos['v'] = $version;
        }

        $cantidad = $giros->max('cantidad_fotos');
        if ($cantidad && $cantidad !== 36) {
            $datos['framesGiro'] = $cantidad;
        }

        if ($this->conEditar) {
            $datos['editar'] = route('panel.prendas.edit', $p);
        }

        return $datos;
    }

    /** Dirección pública de un archivo guardado en storage/app/public. */
    public function archivo(?string $ruta): string
    {
        return $ruta ? asset('storage/'.ltrim($ruta, '/')) : '';
    }

    /**
     * Foto para un bloque de categoría de la portada: un modelo con una prenda de esa categoría
     * (si hay) o la foto de la prenda sola.
     */
    public function fotoDeCategoria(Categoria $categoria): ?string
    {
        $giro = Giro::query()
            ->where('publicado', true)
            ->whereHas('producto', fn ($q) => $q->where('categoria_id', $categoria->id)->where('visible', true))
            ->with('producto')
            ->orderByRaw("grupo = 'hombre' desc")
            ->first();

        if ($giro) {
            return $this->archivo($giro->fotoPublicada('frente'));
        }

        $foto = FotoProducto::query()
            ->where('lado', FotoProducto::LADO_FRENTE)->whereNotNull('ruta')
            ->whereHas('producto', fn ($q) => $q->where('categoria_id', $categoria->id)->where('visible', true))
            ->join('productos', 'productos.id', '=', 'fotos_producto.producto_id')
            ->orderBy('productos.orden')
            ->select('fotos_producto.*')
            ->first();

        return $foto ? $this->archivo($foto->ruta) : null;
    }
}
