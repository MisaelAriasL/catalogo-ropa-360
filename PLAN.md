# Catálogo de ropa con panel · Plan por etapas

Catálogo web de ropa (deportiva por ahora) con **modelos que giran 360° con cada prenda** y un **panel de
administración** para que cada tienda cliente agregue sus prendas sola, sin programar.

Nace de `prompt-de-paginas-creados/catalogo-ropa` (la versión estática, que se abre con doble clic). Ese
proyecto queda como está; este es la versión con servidor, pensada como **plantilla para vender a otras tiendas**.

Laravel 12 · PHP 8.4 (`C:\php\8.4\php.exe`) · MySQL/MariaDB (XAMPP) · Blade + Alpine.js + Tailwind 4 (panel) ·
el catálogo público reutiliza el HTML/CSS/JS ya hecho · Python 3 + rembg + OpenCV para procesar fotos y videos.

---

## Quién usa qué (decidido 2026-11-26)
| Persona | Qué hace | ¿Inicia sesión? |
|---|---|---|
| **La tienda** (cliente que compra el sistema, ej. ASFALTO) | Agrega prendas, cambia precios, fotos, ajustes | Sí, rol `tienda` |
| **Soporte** (el dueño del sistema, para ayudar) | Todo lo de la tienda + crear/reiniciar cuentas | Sí, rol `soporte` |
| **Compradores** (los clientes de la tienda) | Miran el catálogo, eligen talla, piden por WhatsApp | **No.** Solo miran |

## Cómo se entra (decidido 2026-11-26)
- **Todos usan el mismo link** (ej. `asfalto.com.bo`) y ven el catálogo tal cual.
- **Al sistema se entra SOLO por la dirección `/panel`** (ej. `asfalto.com.bo/panel`). **No hay ningún botón ni
  enlace visible** de "Iniciar sesión" en la página pública: es más profesional y queda oculto para los compradores.
  La tienda guarda esa dirección en favoritos.
- `/panel` sin sesión → pantalla de ingreso (usuario + contraseña) con el diseño de la marca.
  Con sesión → el panel.
- `/panel` **no aparece en Google**: `noindex` en esas páginas y `Disallow: /panel` en `robots.txt`.
- **Límite de intentos** de ingreso (ej. 5 por minuto) y registro de ingresos fallidos.
- Se **quita el botón "CUENTA"** de la cabecera pública (los compradores no necesitan cuenta).
- **Con la sesión iniciada, la tienda ve su catálogo igual que los compradores, más:**
  - una **barra arriba** solo para ella: "● Estás como ASFALTO · + Nueva prenda · Panel · Cerrar sesión";
  - un botón **"✎ Editar"** en cada tarjeta y en la página de cada prenda, que lleva a su formulario en el panel.
  - Los compradores nunca ven la barra ni los botones (se arman en el servidor solo si hay sesión).
- **No** se edita escribiendo encima de la página: los cambios se hacen en los formularios del panel.

## Cómo llegan los compradores a la página
- Principal: **link y código QR** (Instagram, WhatsApp, local, bolsas). El panel puede generar el QR.
- **Google:** dominio propio + Google Search Console + ficha de Google Maps (etapa de publicación). Tarda unas semanas.

---

## Qué hace el cliente (la tienda) en el panel
1. Entra por **/panel** con usuario y contraseña.
2. **Nueva prenda** → nombre, precio, categoría, tallas, descripción, composición, cuidados, "nuevo".
3. Sube la **foto de la prenda** (frente y, si tiene, espalda) → el sistema le quita el fondo y la recorta.
4. Sube el **video de Flow** del modelo girando con la prenda puesta y elige el modelo (Hombre 03, Mujer 05…).
   Marca en el video dónde está de frente / perfil / espalda (con un deslizador) o deja que el sistema lo calcule.
5. **Guardar** → el servidor procesa en segundo plano (quita fondos, saca 36 fotos, alinea) y avisa "Listo".
   Ve una vista previa del giro y lo **publica**.
6. Edita precios, oculta prendas agotadas, cambia el orden, borra.
7. **Configuración de la tienda:** marca, logo, WhatsApp, redes, color con que abre la página (4 temas), textos de la portada.

El video lo sigue haciendo el cliente en **Flow** (Google). El panel trae una **guía** con el texto exacto para
pegar en Flow y los requisitos (cuerpo entero, fondo gris liso, una vuelta completa, 8 s, descargar en 1080p).

---

## Decisiones de arquitectura (propuestas, a confirmar en la etapa 0)
- **Una instalación por tienda** (cada cliente su copia, su base de datos y su dominio). Más simple y segura para
  empezar. Una plataforma para muchas tiendas a la vez (multi-tienda) queda para más adelante.
- **El catálogo público no se reescribe:** las vistas Blade inyectan los datos con
  `<script>window.DATOS = @json($productos)</script>` y siguen usando `main.js`, `viewer360.js` y `temas.css`
  casi sin cambios. Lo que hoy está en `data.js` y `modelos.js` pasa a la base de datos.
- **Tablas:**
  - `productos` (slug, nombre, precio, categoria_id, genero, nuevo, visible, orden, descripción, composición, cuidados)
  - `producto_tallas`, `categorias`
  - `modelos` (los maniquíes fijos: id tipo `hombre-03`, nombre, género, fotos base)
  - `fotos_producto` (frente/espalda, original y procesada)
  - `giros` (producto + modelo, video original, puntos clave, **estado**: pendiente / procesando / listo / error,
    cantidad de fotos, publicado sí/no)
  - `ajustes` (marca, WhatsApp, redes, tema por defecto, textos)
  - `users` (dueño de la tienda; más adelante, empleados)
- **Procesamiento en segundo plano** con la **cola de Laravel** (`queue:work`): un *Job* llama a los scripts de
  Python que ya existen (`preparar-prendas.py`, `video-a-giro.py`, adaptados para recibir rutas por parámetro).
  La página del panel muestra el estado y se actualiza sola.
- **Archivos** en `storage/app/public` (enlazado a `public/storage`): `productos/<slug>/front.webp`,
  `.../giro/<modelo>/001…036.webp`. Videos originales guardados aparte (no públicos).
- **Regla de catálogo:** las prendas que solo muestran al modelo con ropa gris se ocultan cuando la tienda
  publica prendas con giro (un interruptor en Ajustes: "mostrar solo prendas con modelo").
- **Seguridad:** panel detrás de login; validar tipo y tamaño de archivos (imágenes ≤ 10 MB, videos mp4 ≤ 100 MB,
  máximo 30 s); nombres de archivo generados por el sistema (nunca el del usuario); CSRF; límite de intentos de ingreso.

---

## Etapa 0 · Decisiones antes de programar
- [x] 0.1 Confirmar: una instalación por tienda (recomendado) o multi-tienda. → **Una por tienda** (2026-11-26).
      Desarrollo local: XAMPP (solo MySQL/MariaDB) + PHP 8.4 de `C:\php\8.4` con `php artisan serve`.
- [ ] 0.2 (se decide al publicar) Hosting para producción: **VPS** (Ubuntu, 2 GB de RAM mínimo, porque rembg usa bastante memoria).
      Costo aprox. 5–12 USD/mes. (Un hosting compartido común NO sirve: no deja correr Python ni la cola.)
- [ ] 0.3 Dominio de la primera tienda (o subdominio de prueba).
- [ ] 0.4 Nombre del producto/plantilla (por ahora "ASFALTO" es la marca de ejemplo).

## Etapa 1 · Base del proyecto
- [x] 1.1 Proyecto Laravel 12 con PHP 8.4, base `catalogo_ropa` en MySQL de XAMPP, Breeze (login) en español.
      Ingreso en **/panel** (no en `/login`), roles `tienda` y `soporte`, límite de intentos, `noindex`, sin
      registro público (las cuentas las crea soporte).
      *Hecho 2026-11-26:* Laravel 12.49 + Breeze (Blade) pasado a Tailwind 4. Ingreso con usuario **o** correo,
      5 intentos/min por usuario + 20/min por IP, tabla `registro_ingresos`, cuentas activas/inactivas,
      `X-Robots-Tag` + `robots.txt`. Se quitaron registro, recuperar por correo, verificación y borrar cuenta.
      Cuentas: `php artisan tienda:usuario`. Traducciones en `lang/es` (escritas a mano: el antivirus bloqueó laravel-lang).
- [x] 1.2 Migraciones y modelos: categorías, productos, tallas, modelos (maniquíes), fotos, giros, ajustes.
- [x] 1.3 *Seeders* con lo que ya existe: los 10 modelos, las categorías (Deportivos, Juegos de fútbol,
      Accesorios), el rompevientos con sus 2 giros (Hombre 03, Mujer 05) y las prendas de ejemplo.
      (28 prendas con los mismos `id` de `data.js`; datos en `database/seeders/datos/prendas.php`.)
- [x] 1.4 Copiar al proyecto los assets actuales (modelos, giros, fotos de prendas) a `storage`.
      Quedan en `database/seeders/archivos/` (parte de la plantilla) y el seeder los copia a `storage/app/public`.
      No se copiaron las carpetas viejas que `data.js` ya no usa (cargo, hoodie, jean, poleras…).

## Etapa 2 · Catálogo público desde la base de datos
- [x] 2.1 Rutas `/` (portada) y `/prenda/{slug}` con Blade, reutilizando el HTML, `css/` y `js/` actuales.
- [x] 2.2 Los datos salen de la base (adiós `data.js` / `modelos.js`); `main.js` sin cambios de lógica.
      (`app/Support/Catalogo.php` arma `window.DATOS/MODELOS/TIENDA` con la misma forma. En `main.js` solo
      cambiaron las direcciones (`window.RUTAS`), las categorías desde la base y el botón Editar.)
- [x] 2.3 Quitar el botón "CUENTA" de la cabecera. Con sesión iniciada: barra superior de la tienda y botones
      "✎ Editar" en tarjetas y en la página de prenda (solo se generan si hay sesión).
      Al ingresar por /panel la tienda llega al catálogo. "Editar" y "+ Nueva prenda" abren páginas provisorias
      hasta la etapa 3. Una prenda oculta solo la ve la tienda (vista previa).
- [x] 2.4 Comprobar que todo sigue igual: 4 temas + botón COLOR, giro 360°, HOMBRE · MUJER, modal de la prenda,
      fotos frente/espalda con modal mediano, carrito, WhatsApp, filtros. (Revisado en navegador, escritorio y celular.)
      Nota: `php artisan serve` atiende de a una petición y a veces corta alguna foto del giro; en el VPS no pasa (Nginx).

## Etapa 3 · Panel: prendas
- [x] 3.1 Diseño del panel (con los mismos colores del tema elegido).
- [x] 3.2 Lista de prendas: buscar, filtrar por categoría, visible/oculta, orden (arrastrar).
- [x] 3.3 Crear / editar prenda (formulario con validación).
- [x] 3.4 Subir foto de la prenda → *Job* quita el fondo y recorta → vista previa.
      (`herramientas/procesar-foto.py` + `App\Jobs\ProcesarFotoPrenda`; ~8 s por foto. La página se actualiza sola.)
- [x] 3.5 Borrar prenda (con confirmación; borra también sus archivos).
- [x] 3.6 (agregado 2026-11-26) **Usuarios** para soporte: crear cuentas, cambiar contraseñas, rol, activar/desactivar,
      y ver los últimos intentos de ingreso. Cambiar la contraseña o desactivar cierra las sesiones de esa cuenta.
      Contraseñas en pruebas: mínimo 4 caracteres (`asfalto`/`asfalto`, `soporte`/`soporte`); en producción, mínimo 10
      con letras y números → **cambiarlas antes de publicar** (etapa 7).
      Para trabajar en local: `iniciar.bat` (servidor + cola).
- [x] 3.7 (ajustes 2026-11-26) **Color:** el botón COLOR solo aparece en el catálogo y solo con sesión; lo elegido
      se guarda en Ajustes (`tema`) y lo ven todos (compradores, ingreso y panel). El panel no tiene selector.
      **Formulario de prenda = maqueta B** (`maquetas/editar-prenda-b.html`): misma forma que la página de la prenda;
      sin tallas (las nuevas reciben S·M·L·XL; al editar no se tocan); Cancelar → catálogo; Guardar sin foto nueva →
      página de la prenda en el catálogo; con foto nueva → se queda para ver cómo se quita el fondo.
      El centro (modelo) tiene el lugar para "+ Agregar video de Flow" → se activa en la etapa 4.

## Etapa 4 · Panel: video → giro 360°
- [x] 4.1 Subir video por modelo (elegir Hombre/Mujer y cuál de los modelos).
- [x] 4.2 Marcar los puntos de la vuelta: reproductor con deslizador para indicar frente / perfil / espalda /
      otro perfil / frente (lo que hoy hacemos a mano con `--claves`). Opción "calcular solo" para videos parejos.
      ("Calcular solo" busca cuándo empieza a girar y cuándo vuelve a quedar de frente y reparte parejo;
      si el modelo se detiene, mejor marcar a mano. Lo recomendado en la pantalla es marcar a mano.)
- [x] 4.3 *Job* en la cola: `herramientas/procesar-giro.py` (basado en `video-a-giro.py`) → 36 fotos + frente y
      espalda, en un **borrador** (`productos/<slug>/borradores/<modelo>/`). Estado y % de avance en el panel.
      ~1 min 45 s por video en esta computadora.
- [x] 4.4 Revisión automática de que la vuelta es completa (los dos perfiles miran a lados contrarios) y aviso si
      el video es chico (< 720 px) o no muestra los pies. (Probado: el video de media vuelta da el aviso.)
- [x] 4.5 Vista previa del giro → botón **Publicar** (copia a `giro/<modelo>/` y `modelos/<modelo>-frente|espalda`).
      Si se vuelve a procesar, lo publicado sigue visible hasta publicar lo nuevo. "Quitar del catálogo" y "Borrar".
      Las fotos llevan `?v=` para que no se vean versiones viejas guardadas en el navegador.
      La regla "mostrar solo prendas con modelo" ya funciona (`ajustes.solo_con_modelo`); su interruptor va en la etapa 5.
- [x] 4.6 Guía de Flow dentro del panel (texto para copiar, requisitos, ejemplos).
- [x] 4.7 (cambio 2026-11-26) **El modelo es la persona del video**, no uno de los 10 fijos: solo se indica
      hombre / mujer (si la prenda es de uno solo, va ese). Tabla `giros`: `grupo` + `carpeta` propia.
      **Prenda nueva:** foto del deportivo (derecha) + video del modelo (centro, con la vuelta) en el mismo formulario.
      **Editar:** "Cambiar modelo" va directo al archivo; el video anterior queda como "Modelo 1" y la tienda elige
      cuál se muestra ("Usar este"); uno publicado por grupo. El primer video de un grupo se publica solo si las
      revisiones salen bien. Los 10 modelos fijos quedan para prendas sin video (ropa gris) y "Nuestros modelos".
      En el catálogo, cada prenda trae `modelosPropios` (main.js los usa en vez de los fijos).
      Probado con un video real (Buzo Celeste y Negro, hombre): se publicó solo, gira en el catálogo.
- [x] 4.8 (2026-11-26) Prenda nueva = **foto + video y nada más**: "Calcular solo" viene elegido (se mejoró: ignora
      saltos de compresión al inicio del video; en el video real coincide con lo marcado a mano). "Marcar a mano"
      queda para cuando la vista previa no sale bien. Se quitó "Nuestros modelos" de la portada. En "Nueva prenda"
      el centro muestra un modelo fijo al azar (hombre y mujer) con ropa gris mientras no hay video.
      **Fotos de prenda del mismo tamaño:** `procesar-foto.py` ya no usa un lienzo fijo 800×1200 (un deportivo
      completo, casi cuadrado, quedaba chico); ahora recorta al contorno + margen igual (4 %). Para volver a procesar
      las fotos ya subidas: `php artisan tienda:reprocesar-fotos [slug]`.
      **Acuerdo:** las prendas de ejemplo en ropa gris se van borrando **una a una**, a medida que se suben las
      reales con su video (también de los seeders). Primera: "Buzo Celeste y Negro" (2026-11-26). Cuando no queden,
      encender "mostrar solo prendas con modelo".
      Videos de hasta 100 MB: `php/subidas.ini` (lo carga `iniciar.bat` con PHP_INI_SCAN_DIR; no toca el php.ini general).

## Etapa 5 · Panel: ajustes de la tienda
- [x] 5.0 (2026-11-27) **Roles renombrados:** "tienda" → **usuario** (los clientes) y "soporte" → **administrador**
      (el dueño del sistema). Las cuentas y sus contraseñas no cambian (`asfalto`, `soporte`). Gate `administrador`.
- [x] 5.1 Marca, logo, WhatsApp, redes, textos de la portada. (Panel → **Ajustes**)
      - Nombre de la marca y **logo**: solo administrador (PNG/JPG/WEBP ≤ 2 MB, sin SVG). El logo reemplaza al
        nombre en la cabecera y el pie del catálogo, en el ingreso y en el menú del panel.
      - WhatsApp (se limpia a solo números), Instagram, TikTok, textos de la portada (título con *resaltado*),
        franja, bloque "Arma el juego de tu equipo" (se puede esconder): usuario y administrador.
      - Pie de página: queda como está; se arma con cada cliente.
- [x] 5.2 Color con que abre la página (Dorado, Esmeralda, Atardecer, Orquídea): también en Ajustes.
      Interruptor "Mostrar solo prendas con modelo" en Ajustes (apagado hasta subir los videos de todas).
- [x] 5.3 ~~Modelos~~ → ya no hace falta (el modelo es la persona del video). En su lugar: **Categorías**
      (Panel → Ajustes → Categorías): crear, editar y borrar; solo se borra si no tiene prendas.

## Etapa 6 · Calidad
- [x] 6.1 Pruebas automáticas (PHPUnit): permisos, validación de archivos, estados del giro, catálogo público,
      cabeceras de seguridad (98 pruebas).
- [x] 6.2 Revisión de seguridad (2026-11-27). Bien: rutas del panel con sesión + rol, CSRF en todos los formularios,
      ninguna ruta GET cambia datos, consultas con Eloquent, Blade y main.js escapan los textos de la tienda,
      subidas solo imagen/video con nombre inventado por el sistema (sin SVG), videos y originales privados,
      Python sin consola (lista de argumentos), contraseñas con hash, límite de intentos, mensaje de ingreso que
      no revela si el usuario existe, `npm audit` sin problemas.
      Arreglado: cabeceras de seguridad en todas las páginas (`app/Http/Middleware/CabecerasSeguridad.php`:
      CSP con nonce, X-Frame-Options, nosniff, Referrer-Policy, sin X-Powered-By) y `storage/app/public/.htaccess`
      (nunca ejecuta PHP ni lista archivos en la carpeta de subidas).
- [x] 6.3 Prueba completa en celular y computadora (2026-11-27, Playwright en 375 / 768 / 1024 / 1440 px):
      0 errores de consola y 0 archivos que no cargan en catálogo y panel; filtros, HOMBRE/MUJER, buscador, giro,
      modelos, carrito (agregar, +1, quitar, total, enlace de WhatsApp), modales, ingreso y salida funcionan;
      axe-core sin fallas WCAG AA en 10 páginas; teclado y foco bien (carrito y modales).
      Arreglado: menú del panel desbordaba en tableta (ahora el menú completo desde 1024 px), tabla de usuarios
      en celular, texto viejo "tallas" en el inicio del panel. Capturas de referencia en `.qa/referencia/`.

## Etapa 7 · Publicación
- [ ] 7.1 VPS: Nginx + PHP-FPM 8.4 + MySQL + Python (entorno virtual con rembg y OpenCV, modelo de IA descargado).
- [ ] 7.2 `supervisor` para mantener corriendo la cola; tareas programadas.
- [ ] 7.3 Dominio + HTTPS (Let's Encrypt), copias de seguridad diarias de la base y de `storage`.
- [ ] 7.4 Manual corto para la tienda (cómo subir una prenda paso a paso, con capturas).
- [ ] 7.5 Lista de seguridad al publicar (de la revisión 6.2):
      `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`, `COLA_AUTOMATICA=false`;
      cambiar las contraseñas de prueba (`asfalto`, `soporte`); Nginx: `server_tokens off` y no ejecutar PHP
      dentro de `/storage` (el `.htaccess` solo sirve con Apache); correr `composer audit` en el VPS
      (en esta computadora el antivirus corta la conexión con packagist).

## Etapa 8 · Plantilla para nuevos clientes
- [ ] 8.1 Instalador / guía para crear una tienda nueva en minutos (copiar, configurar `.env`, marca, colores).
- [ ] 8.2 Lista de costos para cotizar a cada cliente (hosting, dominio, configuración).

## Para más adelante (no entra ahora)
- Multi-tienda (varias tiendas en una sola instalación).
- Pagos en línea / QR integrado.
- Que el panel genere el video con IA directamente (por ejemplo, con la API de Veo/Flow si se habilita), sin pasar por Flow a mano.

## Riesgos a vigilar
- **rembg es pesado:** procesar un video toma 1–3 minutos en CPU. Por eso va en la cola, nunca en la petición web.
- **Calidad de los videos de IA:** a veces cambian el diseño de la prenda o no dan la vuelta completa → la revisión
  de la 4.4 y la vista previa antes de publicar.
- **Derechos de las prendas:** las tiendas deben subir solo diseños propios (aviso en el panel).
