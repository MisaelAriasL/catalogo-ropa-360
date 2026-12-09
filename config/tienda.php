<?php

/*
 * Configuración de la tienda.
 *
 * "ajustes" son los valores POR DEFECTO: la tienda los cambia desde el panel (etapa 5)
 * y lo que guarde queda en la tabla "ajustes", que tiene prioridad sobre esto.
 */
return [

    // Temas de color del catálogo (css/temas.css). El primero es el de respaldo.
    'temas' => ['dorado', 'esmeralda', 'atardecer', 'orquidea'],

    // Python con rembg, para quitar el fondo de las fotos (herramientas/procesar-foto.py).
    // En el VPS será la ruta del entorno virtual, ej. /var/www/tienda/venv/bin/python
    'python' => env('PYTHON_BIN', 'python'),

    // Encender solo el procesador de fotos y videos al subir algo (computadora de trabajo con XAMPP).
    // En el servidor publicado va en false: ahí lo mantiene encendido "supervisor".
    'cola_automatica' => (bool) env('COLA_AUTOMATICA', false),
    // PHP de línea de comandos que corre la cola (Apache usa otro PHP por dentro).
    'php_cli' => env('PHP_CLI', 'php'),

    // Tallas que reciben las prendas nuevas (el formulario no pide tallas: se eligen en la tienda).
    'tallas_por_defecto' => ['S', 'M', 'L', 'XL'],

    // WhatsApp del administrador (el dueño del sistema), para "¿Olvidaste tu contraseña?".
    'soporte_whatsapp' => env('SOPORTE_WHATSAPP', ''),

    // Cuentas que crea "php artisan db:seed" (UsuarioSeeder). Sin contraseña en el .env, se inventa una.
    // (Las variables del .env conservan sus nombres: SOPORTE_* = administrador, TIENDA_* = usuario.)
    'cuentas_iniciales' => [
        'administrador' => [
            'usuario' => env('SOPORTE_USUARIO', 'soporte'),
            'nombre' => env('SOPORTE_NOMBRE', 'Soporte'),
            'email' => env('SOPORTE_EMAIL', 'soporte@example.com'),
            'password' => env('SOPORTE_PASSWORD'),
        ],
        'usuario' => [
            'usuario' => env('TIENDA_USUARIO', 'tienda'),
            'nombre' => env('TIENDA_NOMBRE', 'Tienda'),
            'email' => env('TIENDA_EMAIL', 'tienda@example.com'),
            'password' => env('TIENDA_PASSWORD'),
        ],
    ],

    'ajustes' => [
        // Marca (solo el administrador): nombre y logo (ruta en storage/app/public; vacío = se muestra el nombre).
        'marca' => 'MARCA',
        'logo' => '',
        'lema' => '',
        'tema' => 'dorado',
        'moneda' => 'Bs',
        'whatsapp' => '',
        'instagram' => '',
        'tiktok' => '',
        // Regla del catálogo: ocultar las prendas que solo se ven en el modelo con ropa gris.
        'solo_con_modelo' => '0',

        // Textos de la portada. En los títulos, lo que va entre *asteriscos* sale resaltado y cada renglón es una línea.
        'portada_antetitulo' => 'Fútbol · Futsal · Envíos a toda Bolivia',
        'portada_titulo' => "Viste a\ntu *equipo*",
        'portada_bajada' => 'Deportivos y juegos sublimados con nombre, número y escudo. Míralos girar 360° en nuestros modelos antes de pedir.',
        'portada_mensaje' => 'Hola, quiero información sobre sus deportivos y juegos de fútbol.',
        'portada_franja' => 'Envíos a toda Bolivia ✦ Personaliza tu juego ✦ Nombre y número ✦ Fútbol y futsal ✦ Pide por WhatsApp',

        // Bloque "Arma el juego de tu equipo".
        'equipo_mostrar' => '1',
        'equipo_titulo' => 'Arma el juego de *tu equipo*',
        'equipo_puntos' => "Polera y short sublimados con tus colores\nNombre y número de cada jugador\nEscudo y auspiciadores\nPara fútbol y futsal",
        'equipo_texto' => 'Cuéntanos tus colores y cuántos jugadores son, y te enviamos el diseño y el precio.',
        'equipo_mensaje' => 'Hola, quiero cotizar juegos de fútbol para mi equipo.',
    ],

];
