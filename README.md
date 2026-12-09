# Catálogo de ropa 360° con panel de administración

Catálogo web para tiendas de ropa donde **cada prenda se ve puesta en un modelo que gira 360°**,
con un **panel de administración** para que la tienda agregue sus prendas sola, sin saber programar.
Pensado como **plantilla para vender a varias tiendas** (la marca, el logo y los colores se cambian desde el panel).

**Desarrollado por:** Juan Misael Arias Luna · Ingeniero de Sistemas · La Paz, Bolivia
**Estado:** funcionando en local.

## Tecnologías
Laravel 12 · PHP 8.4 · MySQL / MariaDB · Blade · Alpine.js · Tailwind CSS 4 · colas de Laravel ·
Python (rembg + OpenCV) para procesar fotos y videos · PHPUnit

## Funciones
**Catálogo público (lo que ve el comprador)**
- Portada animada, filtros por hombre/mujer y categoría, buscador.
- Ficha de cada prenda con el **modelo girando 360°**, tallas, colores y pedido por **WhatsApp**.

**Panel de administración (entrada oculta en `/panel`)**
- Agregar, editar, ocultar, ordenar y borrar prendas, con vista previa.
- La tienda sube la foto y un video del modelo girando: **el servidor quita el fondo y arma el giro 360°**
  en segundo plano (cola de trabajos que se enciende sola).
- Categorías, ajustes de marca (logo, nombre, WhatsApp, colores) y cuentas de usuario.
- Roles `tienda` y `soporte`; registro de ingresos y **límite de intentos** al iniciar sesión.

## Capturas

| Portada del catálogo | Ficha de la prenda |
|---|---|
| ![Portada](capturas/1-inicio.png) | ![Prenda](capturas/2-prenda.png) |

| Giro 360° en el panel | Inicio del panel |
|---|---|
| ![Giro](capturas/3-giro.png) | ![Panel](capturas/4-panel.png) |

| Lista de prendas | Nueva prenda |
|---|---|
| ![Prendas](capturas/5-prendas.png) | ![Nueva](capturas/6-nueva.png) |

## Cómo correrlo en local
```bash
composer install
npm install && npm run build
cp .env.example .env        # configurar MySQL y las cuentas iniciales
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
php artisan serve
```
Guía detallada (XAMPP, cola de trabajos, comandos) en [LEEME-instalacion.md](LEEME-instalacion.md). Plan por etapas en [PLAN.md](PLAN.md).
