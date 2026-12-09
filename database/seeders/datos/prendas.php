<?php

/*
 * Prendas de ejemplo (las mismas de js/data.js del catálogo estático), en el mismo orden.
 * Se conservan los "id" porque main.js los usa para turnar los modelos de cada tarjeta.
 *
 * Campos opcionales: genero, nuevo, espalda (tiene back.*), tallas, composicion, frames,
 * formato (webp|svg), giros (modelos con giro 360° y fotos de frente/espalda).
 *
 * IMPORTANTE: varias fotos son diseños de otras empresas. Sirven para probar el sistema, no para publicar.
 */
return [
    // ---------- Deportivos ----------
    ['id' => 28, 'slug' => 'rompevientos-rojo-blanco', 'nombre' => 'Rompevientos Rojo y Blanco', 'categoria' => 'deportivos', 'precio' => 300, 'nuevo' => true, 'giros' => ['hombre-03', 'mujer-05'], 'descripcion' => 'Conjunto rompevientos con capucha y pantalón azul.'],
    ['id' => 24, 'slug' => 'buzo-marino-hueso', 'nombre' => 'Buzo Azul Marino y Hueso', 'categoria' => 'deportivos', 'precio' => 290, 'nuevo' => true, 'descripcion' => 'Conjunto deportivo de chamarra con cierre y pantalón, azul marino con hombros hueso.'],
    ['id' => 25, 'slug' => 'poleron-rojo-capucha', 'nombre' => 'Polerón Rojo con Capucha', 'categoria' => 'deportivos', 'precio' => 250, 'descripcion' => 'Polerón rojo con mangas negras, capucha y medio cierre.'],
    ['id' => 27, 'slug' => 'parka-amarilla-negra', 'nombre' => 'Parka Amarilla y Negra', 'categoria' => 'deportivos', 'precio' => 380, 'descripcion' => 'Parka acolchada con capucha, amarilla y negra, bolsillos con cierre.'],
    ['id' => 29, 'slug' => 'buzo-rojo-marino', 'nombre' => 'Buzo Rojo y Azul Marino', 'categoria' => 'deportivos', 'precio' => 300, 'descripcion' => 'Conjunto deportivo rojo y azul marino con franjas blancas.'],
    ['id' => 30, 'slug' => 'buzo-azul-gris-capucha', 'nombre' => 'Buzo Azul y Gris con Capucha', 'categoria' => 'deportivos', 'precio' => 300, 'descripcion' => 'Chamarra azul con capucha y pantalón gris.'],
    ['id' => 31, 'slug' => 'buzo-amarillo-medio-cierre', 'nombre' => 'Buzo Amarillo Medio Cierre', 'categoria' => 'deportivos', 'precio' => 280, 'descripcion' => 'Conjunto de entrenamiento: polera medio cierre amarilla y pantalón negro.'],
    ['id' => 32, 'slug' => 'buzo-blanco-turquesa', 'nombre' => 'Buzo Blanco y Turquesa', 'categoria' => 'deportivos', 'precio' => 290, 'espalda' => true, 'nuevo' => true, 'descripcion' => 'Buzo de equipo blanco, azul marino y turquesa, personalizable con escudo.'],
    ['id' => 33, 'slug' => 'buzo-capucha-neon', 'nombre' => 'Buzo con Capucha Azul Neón', 'categoria' => 'deportivos', 'precio' => 300, 'descripcion' => 'Buzo azul marino con detalles verde neón y capucha.'],
    ['id' => 34, 'slug' => 'buzo-gris-rojo', 'nombre' => 'Buzo Gris y Rojo', 'categoria' => 'deportivos', 'precio' => 290, 'espalda' => true, 'descripcion' => 'Chamarra gris con costados rojos y pantalón rojo.'],
    ['id' => 36, 'slug' => 'buzo-gris-negro-capucha', 'nombre' => 'Buzo Gris y Negro con Capucha', 'categoria' => 'deportivos', 'precio' => 300, 'espalda' => true, 'descripcion' => 'Chamarra gris con mangas negras, capucha y pantalón negro con franja verde.'],
    ['id' => 37, 'slug' => 'poleron-medio-cierre-verde', 'nombre' => 'Polerón Medio Cierre Verde', 'categoria' => 'deportivos', 'precio' => 240, 'descripcion' => 'Polerón de entrenamiento azul marino y verde con medio cierre.'],
    ['id' => 38, 'slug' => 'chamarra-verde-panal', 'nombre' => 'Chamarra Verde Panal', 'categoria' => 'deportivos', 'precio' => 260, 'descripcion' => 'Chamarra azul marino y verde con diseño de panal.'],

    // ---------- Juegos de fútbol (polera + short) ----------
    ['id' => 12, 'slug' => 'conjunto-mosaico-azul', 'nombre' => 'Juego Mosaico Azul', 'categoria' => 'futbol', 'precio' => 160, 'nuevo' => true, 'descripcion' => 'Camiseta y short para fútbol o futsal con diseño de mosaico azul y blanco.'],
    ['id' => 13, 'slug' => 'conjunto-rayo-rojo', 'nombre' => 'Juego Rayo Rojo', 'categoria' => 'futbol', 'precio' => 160, 'descripcion' => 'Camiseta y short rojo con rayos blancos.'],
    ['id' => 14, 'slug' => 'conjunto-geometrico-azul', 'nombre' => 'Juego Geométrico Azul', 'categoria' => 'futbol', 'precio' => 160, 'descripcion' => 'Camiseta y short con formas geométricas azules y blancas.'],
    ['id' => 15, 'slug' => 'conjunto-astillas-turquesa', 'nombre' => 'Juego Astillas Turquesa', 'categoria' => 'futbol', 'precio' => 160, 'descripcion' => 'Camiseta y short con astillas turquesa sobre negro.'],
    ['id' => 16, 'slug' => 'conjunto-triangulos-naranja', 'nombre' => 'Juego Triángulos Naranja', 'categoria' => 'futbol', 'precio' => 160, 'descripcion' => 'Camiseta y short naranja y azul con triángulos.'],
    ['id' => 17, 'slug' => 'conjunto-camuflaje-rosa', 'nombre' => 'Juego Camuflaje Rosa', 'categoria' => 'futbol', 'precio' => 160, 'descripcion' => 'Camiseta y short con camuflaje pixelado rosa y negro.'],
    ['id' => 18, 'slug' => 'conjunto-damero-rojo-azul', 'nombre' => 'Juego Damero Rojo y Azul', 'categoria' => 'futbol', 'precio' => 170, 'espalda' => true, 'nuevo' => true, 'descripcion' => 'Camiseta mitad roja y mitad azul con damero, y short blanco.'],
    ['id' => 19, 'slug' => 'conjunto-rayos-blanco-negro', 'nombre' => 'Juego Rayos Blanco y Negro', 'categoria' => 'futbol', 'precio' => 160, 'descripcion' => 'Camiseta y short con rayos blancos y manchas rojas.'],
    ['id' => 20, 'slug' => 'conjunto-chevron-turquesa', 'nombre' => 'Juego Chevron Turquesa', 'categoria' => 'futbol', 'precio' => 160, 'descripcion' => 'Camiseta y short con chevrones turquesa y azul marino.'],
    ['id' => 21, 'slug' => 'conjunto-tigre-amarillo', 'nombre' => 'Juego Tigre Amarillo', 'categoria' => 'futbol', 'precio' => 160, 'descripcion' => 'Camiseta y short azul marino con franjas de tigre amarillas.'],
    ['id' => 22, 'slug' => 'conjunto-graffiti-gris', 'nombre' => 'Juego Graffiti Gris', 'categoria' => 'futbol', 'precio' => 160, 'descripcion' => 'Camiseta y short con graffiti gris, turquesa y amarillo.'],
    ['id' => 23, 'slug' => 'conjunto-ola-amarilla', 'nombre' => 'Juego Ola Amarilla', 'categoria' => 'futbol', 'precio' => 160, 'descripcion' => 'Camiseta y short amarillo y azul con ola blanca.'],

    // ---------- Accesorios (ejemplos dibujados; la gorra tiene giro 360° de la prenda sola) ----------
    ['id' => 7, 'slug' => 'gorra-cinco-paneles', 'nombre' => 'Gorra Cinco Paneles', 'categoria' => 'accesorios', 'precio' => 129, 'formato' => 'svg', 'espalda' => true, 'frames' => 36, 'tallas' => ['ÚNICA'], 'descripcion' => 'Gorra de cinco paneles con visera plana y símbolo bordado al frente.', 'composicion' => '100% nylon. Correa ajustable.'],
    ['id' => 8, 'slug' => 'bolso-cruzado-tech', 'nombre' => 'Bolso Cruzado Tech', 'categoria' => 'accesorios', 'precio' => 199, 'formato' => 'svg', 'espalda' => true, 'tallas' => ['ÚNICA'], 'descripcion' => 'Bolso cruzado resistente al agua con correa regulable y bolsillo interno.', 'composicion' => 'Poliéster ripstop con recubrimiento impermeable.'],
];
