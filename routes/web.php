<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\CatalogoController;
use App\Http\Controllers\Panel\AjusteController;
use App\Http\Controllers\Panel\CategoriaController;
use App\Http\Controllers\Panel\GiroController;
use App\Http\Controllers\Panel\PrendaController;
use App\Http\Controllers\Panel\TemaController;
use App\Http\Controllers\Panel\UsuarioController;
use App\Http\Controllers\PanelController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Catálogo público (lo ven los compradores, sin iniciar sesión)
|--------------------------------------------------------------------------
| Con la sesión de la tienda iniciada se ve igual, más la barra de la tienda y los botones "✎ Editar".
*/
Route::get('/', [CatalogoController::class, 'inicio'])->name('inicio');
Route::get('/prenda/{producto:slug}', [CatalogoController::class, 'prenda'])->name('prenda');

/*
|--------------------------------------------------------------------------
| Panel de la tienda — se entra SOLO escribiendo /panel
|--------------------------------------------------------------------------
| No hay botón de "Iniciar sesión" en la página pública, ni rutas /login o /register.
| Todo lo de aquí lleva la cabecera "X-Robots-Tag: noindex" (y robots.txt lo bloquea).
*/
Route::prefix('panel')->middleware('noindexar')->group(function () {
    // Sin sesión muestra el ingreso; con sesión, el inicio del panel.
    Route::get('/', [PanelController::class, 'inicio'])->middleware('cuenta.activa')->name('panel');

    // Ingresar: 5 intentos por usuario (LoginRequest) y 20 por IP por minuto (throttle:ingreso).
    Route::post('/', [AuthenticatedSessionController::class, 'store'])
        ->middleware(['guest', 'throttle:ingreso'])
        ->name('ingresar');

    Route::middleware(['auth', 'cuenta.activa'])->group(function () {
        Route::post('salir', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

        // Mi cuenta: nombre, usuario, correo y contraseña.
        Route::get('cuenta', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::patch('cuenta', [ProfileController::class, 'update'])->name('profile.update');
        Route::put('cuenta/clave', [PasswordController::class, 'update'])->name('password.update');

        // Color de la tienda (botón COLOR del catálogo, solo con sesión).
        Route::post('tema', TemaController::class)->middleware('can:administrar-tienda')->name('panel.tema');

        // Prendas (usuario y administrador).
        Route::middleware('can:administrar-tienda')->prefix('prendas')->name('panel.prendas.')->group(function () {
            Route::get('/', [PrendaController::class, 'index'])->name('index');
            Route::get('nueva', [PrendaController::class, 'create'])->name('create');
            Route::post('/', [PrendaController::class, 'store'])->name('store');
            Route::post('orden', [PrendaController::class, 'ordenar'])->name('ordenar');
            Route::get('{producto:slug}/editar', [PrendaController::class, 'edit'])->name('edit');
            Route::put('{producto:slug}', [PrendaController::class, 'update'])->name('update');
            Route::delete('{producto:slug}', [PrendaController::class, 'destroy'])->name('destroy');
            Route::patch('{producto:slug}/visible', [PrendaController::class, 'visible'])->name('visible');
            Route::get('{producto:slug}/fotos', [PrendaController::class, 'estadoFotos'])->name('fotos');

            // Giros 360° (video de Flow → vista previa → publicar). El giro siempre es de esa prenda.
            Route::prefix('{producto:slug}/giros')->name('giros.')->scopeBindings()->group(function () {
                Route::get('nuevo', [GiroController::class, 'create'])->name('create');
                Route::post('/', [GiroController::class, 'store'])->name('store');
                Route::get('{giro}', [GiroController::class, 'show'])->name('show');
                Route::get('{giro}/estado', [GiroController::class, 'estado'])->name('estado');
                Route::get('{giro}/video', [GiroController::class, 'video'])->name('video');
                Route::post('{giro}/reprocesar', [GiroController::class, 'reprocesar'])->name('reprocesar');
                Route::post('{giro}/publicar', [GiroController::class, 'publicar'])->name('publicar');
                Route::post('{giro}/usar', [GiroController::class, 'usar'])->name('usar');
                Route::post('{giro}/foto', [GiroController::class, 'elegirFoto'])->name('foto');
                Route::post('{giro}/despublicar', [GiroController::class, 'despublicar'])->name('despublicar');
                Route::delete('{giro}', [GiroController::class, 'destroy'])->name('destroy');
            });
        });

        // Ajustes de la tienda (usuario y administrador) y marca/logo (solo administrador).
        Route::middleware('can:administrar-tienda')->group(function () {
            Route::get('ajustes', [AjusteController::class, 'edit'])->name('panel.ajustes');
            Route::put('ajustes', [AjusteController::class, 'update'])->name('panel.ajustes.update');
            Route::post('ajustes/marca', [AjusteController::class, 'marca'])->middleware('can:administrador')->name('panel.ajustes.marca');

            // Categorías: crear, editar y borrar (solo si no tiene prendas).
            Route::resource('categorias', CategoriaController::class)
                ->except('show')->parameters(['categorias' => 'categoria'])->names('panel.categorias');
        });

        // Guía para hacer el video en Flow.
        Route::view('guia-flow', 'panel.guia-flow')->middleware('can:administrar-tienda')->name('panel.guia-flow');

        // Usuarios (solo administrador): crear cuentas, cambiar contraseñas, activar/desactivar.
        Route::middleware('can:administrador')->prefix('usuarios')->name('panel.usuarios.')->group(function () {
            Route::get('/', [UsuarioController::class, 'index'])->name('index');
            Route::get('nuevo', [UsuarioController::class, 'create'])->name('create');
            Route::post('/', [UsuarioController::class, 'store'])->name('store');
            Route::get('{usuario}/editar', [UsuarioController::class, 'edit'])->name('edit');
            Route::put('{usuario}', [UsuarioController::class, 'update'])->name('update');
        });
    });
});
