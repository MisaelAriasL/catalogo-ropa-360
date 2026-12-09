# Catálogo de ropa con panel

Plan por etapas en [PLAN.md](PLAN.md). Maquetas en [maquetas/](maquetas/).

## Arrancar en la computadora (local)

**Forma normal (como CIMAC):** encender **Apache y MySQL** en el panel de XAMPP y entrar a
**http://catalogo.localhost/panel** (catálogo: http://catalogo.localhost).
- El sitio está en `C:\xampp\apache\conf\extra\httpd-vhosts.conf` (copia del original: `httpd-vhosts.conf.respaldo-2026-11-27`).
- El procesador de fotos y videos se enciende solo al subir algo (`COLA_AUTOMATICA=true` en el `.env`,
  `app/Support/ColaLocal.php`) y se apaga cuando termina. Si alguna vez se queda en "Procesando…",
  doble clic en **`cola.bat`** (lo deja encendido).

**Forma alternativa (sin Apache):** encender solo MySQL y:
1. Encender **MySQL** en el panel de XAMPP.
2. Doble clic en **`iniciar.bat`**. Abre dos ventanas negras (no cerrarlas mientras se trabaja):
   - *servidor*: la página en http://127.0.0.1:8000
   - *cola*: el procesador que quita el fondo de las fotos y arma los giros 360° desde los videos de Flow
     (sin ella, se quedan en "Quitando el fondo…" / "Armando el giro…")
   - `iniciar.bat` también carga `php/subidas.ini` (videos de hasta 100 MB). Si arrancas a mano con
     `php artisan serve`, los videos grandes no suben.
3. Se abre solo http://127.0.0.1:8000/panel

Cuentas de prueba: **usuario** `asfalto` / `asfalto` · **administrador** `soporte` / `soporte` (en el `.env`, `TIENDA_*` y `SOPORTE_*`).
El administrador crea cuentas y cambia contraseñas en **Panel → Usuarios**, y el logo y el nombre de la marca en **Panel → Ajustes**.

## Comandos útiles (siempre con `C:\php\8.4\php.exe`)

| Comando | Para qué |
|---|---|
| `artisan migrate:fresh --seed` | Borra la base y la vuelve a llenar con los datos y fotos de ejemplo |
| `artisan tienda:usuario` | Crear una cuenta o cambiarle la contraseña |
| `artisan tienda:usuario asfalto --desactivar` | Bloquear una cuenta (`--activar` para habilitarla) |
| `artisan tienda:reprocesar-giros {slug?}` | Rehacer los giros 360° desde su video (vuelve a calcular frente, perfil y espalda) |
| `artisan test` | Correr las pruebas automáticas |
| `npm run build` | Recompilar el CSS/JS del panel (Tailwind 4) después de cambiar vistas |

Composer con PHP 8.4: `C:\php\8.4\php.exe "%LOCALAPPDATA%\ComposerSetup\bin\composer.phar" <comando>`
(el `composer` normal usa el PHP 8.2 de XAMPP).

## Dónde está cada cosa

- `routes/web.php` — rutas: `/` (catálogo) y todo el panel bajo `/panel`.
- `app/Http/Requests/Auth/LoginRequest.php` — ingreso, límite de intentos y registro de ingresos.
- `app/Models/` — Producto, Categoria, Modelo (maniquí), FotoProducto, Giro, Ajuste, User, RegistroIngreso.
- `config/tienda.php` — temas, ajustes por defecto y cuentas iniciales.
- `database/seeders/datos/prendas.php` y `database/seeders/archivos/` — prendas y fotos de ejemplo.
- Fotos públicas: `storage/app/public` → se ven en `/storage/...`.
