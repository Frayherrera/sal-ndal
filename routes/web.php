<?php

use App\Http\Controllers\CarteraController;
use App\Http\Controllers\CategoriaGastoController;
use App\Http\Controllers\ClienteController;
use App\Http\Controllers\ConteoFisicoController;
use App\Http\Controllers\GastoController;
use App\Http\Controllers\InventarioController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\MateriaPrimaController;
use App\Http\Controllers\MolidoController;
use App\Http\Controllers\MovimientoInventarioController;
use App\Http\Controllers\PagoVentaController;
use App\Http\Controllers\ProduccionController;
use App\Http\Controllers\ProductoTerminadoController;
use App\Http\Controllers\RecetaController;
use App\Http\Controllers\ReporteGastoController;
use App\Http\Controllers\ReporteCamionController;
use App\Http\Controllers\ReporteVentaController;
use App\Http\Controllers\RutaController;
use App\Http\Controllers\TelegramWebhookController;
use App\Http\Controllers\UsuarioController;
use App\Http\Controllers\VendedorController;
use App\Http\Controllers\VentaController;
use App\Http\Controllers\ViajeCamionController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('auth.login');
})->name('welcome');

// Rutas de autenticación
Route::get('/login', [LoginController::class, 'show'])->name('login');
Route::post('/login', [LoginController::class, 'authenticate']);
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

// Bot de Telegram: lo llama Telegram (sin sesión ni CSRF; se valida con la cabecera secreta)
Route::post('/telegram/webhook', TelegramWebhookController::class)
    ->middleware('throttle:120,1')
    ->name('telegram.webhook');

// Módulo Vendedor: ventas de contado o crédito, abonos a sus ventas, su cartera y crear clientes (el admin también entra)
Route::middleware(['auth', 'rol:vendedor,admin'])->prefix('vendedor')->name('vendedor.')->group(function () {
    Route::get('/', [VendedorController::class, 'inicio'])->name('inicio');
    Route::get('ventas', [VendedorController::class, 'ventas'])->name('ventas.index');
    Route::get('ventas/crear', [VendedorController::class, 'crearVenta'])->name('ventas.create');
    Route::post('ventas', [VendedorController::class, 'guardarVenta'])->name('ventas.store');
    Route::get('ventas/{venta}', [VendedorController::class, 'verVenta'])->whereNumber('venta')->name('ventas.show');
    Route::get('ventas/{venta}/editar', [VendedorController::class, 'editarVenta'])->whereNumber('venta')->name('ventas.edit');
    Route::put('ventas/{venta}', [VendedorController::class, 'actualizarVenta'])->whereNumber('venta')->name('ventas.update');
    Route::get('ventas/{venta}/abonos/crear', [VendedorController::class, 'crearAbono'])->whereNumber('venta')->name('ventas.abonos.create');
    Route::post('ventas/{venta}/abonos', [VendedorController::class, 'guardarAbono'])->whereNumber('venta')->name('ventas.abonos.store');
    Route::get('cartera', [VendedorController::class, 'cartera'])->name('cartera');
    Route::get('clientes/crear', [VendedorController::class, 'crearCliente'])->name('clientes.create');
    Route::post('clientes', [VendedorController::class, 'guardarCliente'])->name('clientes.store');
});

// Rutas protegidas del administrador — Módulo Inventario y demás
Route::middleware(['auth', 'rol:admin'])->group(function () {
    // Usuarios (administradores y vendedores)
    Route::resource('usuarios', UsuarioController::class)
        ->parameters(['usuarios' => 'usuario'])
        ->except(['show', 'destroy']);
    Route::post('usuarios/{usuario}/toggle', [UsuarioController::class, 'toggleActivo'])->name('usuarios.toggle');

    // Dashboard
    Route::get('/gestion', [InventarioController::class, 'dashboard'])->name('gestion');

    // Alertas de stock bajo
    Route::get('/inventario/alertas', [InventarioController::class, 'alertas'])->name('inventario.alertas');

    // Materias primas
    // Reportes PDF del inventario actual (antes de los resource para que no los capture {id})
    Route::get('inventario/materia-prima/reporte-pdf', [MateriaPrimaController::class, 'exportPdf'])
        ->name('inventario.materia-prima.export-pdf');
    Route::get('inventario/productos-terminados/reporte-pdf', [ProductoTerminadoController::class, 'exportPdf'])
        ->name('inventario.productos-terminados.export-pdf');

    Route::resource('inventario/materia-prima', MateriaPrimaController::class)
        ->parameters(['materia-prima' => 'materia'])
        ->names('inventario.materia-prima');
    Route::post('inventario/materia-prima/{materia}/toggle', [MateriaPrimaController::class, 'toggleActivo'])
        ->name('inventario.materia-prima.toggle');

    // Producción de materia prima molida
    Route::get('inventario/materia-prima/{materia}/producir-molido', [MolidoController::class, 'create'])
        ->name('inventario.materia-prima.producir-molido');
    Route::post('inventario/materia-prima/{materia}/producir-molido', [MolidoController::class, 'store'])
        ->name('inventario.materia-prima.producir-molido.store');

    // Productos terminados
    Route::resource('inventario/productos-terminados', ProductoTerminadoController::class)
        ->parameters(['productos-terminados' => 'producto'])
        ->names('inventario.productos-terminados');
    Route::post('inventario/productos-terminados/{producto}/toggle', [ProductoTerminadoController::class, 'toggleActivo'])
        ->name('inventario.productos-terminados.toggle');
    Route::get('inventario/productos-terminados/{producto}/eliminar', [ProductoTerminadoController::class, 'confirmarEliminar'])
        ->name('inventario.productos-terminados.eliminar');
    Route::post('inventario/productos-terminados/presentaciones/{presentacion}/ajustar-stock', [ProductoTerminadoController::class, 'ajustarStock'])
        ->name('inventario.productos-terminados.ajustar-stock');

    // Movimientos / Kardex
    Route::get('inventario/movimientos', [MovimientoInventarioController::class, 'index'])
        ->name('inventario.movimientos.index');
    Route::get('inventario/movimientos/crear', [MovimientoInventarioController::class, 'create'])
        ->name('inventario.movimientos.create');
    Route::post('inventario/movimientos', [MovimientoInventarioController::class, 'store'])
        ->name('inventario.movimientos.store');
    Route::get('inventario/movimientos/{movimiento}', [MovimientoInventarioController::class, 'show'])
        ->name('inventario.movimientos.show');
    Route::get('inventario/movimientos/{movimiento}/anular', [MovimientoInventarioController::class, 'anularView'])
        ->name('inventario.movimientos.anular');
    Route::post('inventario/movimientos/{movimiento}/anular', [MovimientoInventarioController::class, 'anular'])
        ->name('inventario.movimientos.anular.store');

    // Conteo físico
    Route::get('inventario/conteo-fisico', [ConteoFisicoController::class, 'index'])
        ->name('inventario.conteo-fisico.index');
    Route::get('inventario/conteo-fisico/crear', [ConteoFisicoController::class, 'create'])
        ->name('inventario.conteo-fisico.create');
    Route::post('inventario/conteo-fisico', [ConteoFisicoController::class, 'store'])
        ->name('inventario.conteo-fisico.store');
    Route::get('inventario/conteo-fisico/{conteo}', [ConteoFisicoController::class, 'show'])
        ->name('inventario.conteo-fisico.show');
    Route::post('inventario/conteo-fisico/{conteo}/detalles', [ConteoFisicoController::class, 'registrarDetalle'])
        ->name('inventario.conteo-fisico.detalles');
    Route::post('inventario/conteo-fisico/{conteo}/completar', [ConteoFisicoController::class, 'completar'])
        ->name('inventario.conteo-fisico.completar');
    Route::post('inventario/conteo-fisico/{conteo}/aprobar', [ConteoFisicoController::class, 'aprobar'])
        ->name('inventario.conteo-fisico.aprobar');
    Route::post('inventario/conteo-fisico/{conteo}/anular', [ConteoFisicoController::class, 'anular'])
        ->name('inventario.conteo-fisico.anular');

    // Recetas (BOM)
    Route::get('inventario/recetas', [RecetaController::class, 'index'])
        ->name('inventario.recetas.index');
    Route::get('inventario/recetas/crear', [RecetaController::class, 'create'])
        ->name('inventario.recetas.create');
    Route::post('inventario/recetas', [RecetaController::class, 'store'])
        ->name('inventario.recetas.store');
    Route::get('inventario/recetas/{producto}/editar', [RecetaController::class, 'edit'])
        ->name('inventario.recetas.edit');
    Route::put('inventario/recetas/{producto}', [RecetaController::class, 'update'])
        ->name('inventario.recetas.update');
    Route::delete('inventario/recetas/{producto}', [RecetaController::class, 'destroy'])
        ->name('inventario.recetas.destroy');

    // Producción
    Route::get('inventario/produccion/crear', [ProduccionController::class, 'create'])
        ->name('inventario.produccion.create');
    Route::post('inventario/produccion', [ProduccionController::class, 'store'])
        ->name('inventario.produccion.store');

    // Clientes
    Route::resource('clientes', ClienteController::class)
        ->parameters(['clientes' => 'cliente'])
        ->except('show');

    // Ventas
    Route::prefix('ventas')->name('ventas.')->group(function () {
        Route::get('/', [VentaController::class, 'index'])->name('index');
        Route::get('crear', [VentaController::class, 'create'])->name('create');
        Route::post('/', [VentaController::class, 'store'])->name('store');
        Route::get('cartera', [CarteraController::class, 'index'])->name('cartera');
        Route::get('reportes/clientes', [ReporteVentaController::class, 'clientes'])->name('reportes.clientes');
        Route::get('exportar', [VentaController::class, 'export'])->name('export');
        Route::get('exportar-pdf', [VentaController::class, 'exportPdf'])->name('export-pdf');

        Route::get('{venta}', [VentaController::class, 'show'])->whereNumber('venta')->name('show');
        Route::get('{venta}/recibo', [VentaController::class, 'recibo'])->whereNumber('venta')->name('recibo');
        Route::get('{venta}/anular', [VentaController::class, 'anularView'])->whereNumber('venta')->name('anular');
        Route::post('{venta}/anular', [VentaController::class, 'anular'])->whereNumber('venta')->name('anular.store');
        Route::get('{venta}/abonos/crear', [PagoVentaController::class, 'create'])->whereNumber('venta')->name('abonos.create');
        Route::post('{venta}/abonos', [PagoVentaController::class, 'store'])->whereNumber('venta')->name('abonos.store');
    });

    // Gastos
    Route::prefix('gastos')->name('gastos.')->group(function () {
        Route::get('/', [GastoController::class, 'index'])->name('index');
        Route::get('crear', [GastoController::class, 'create'])->name('create');
        Route::post('/', [GastoController::class, 'store'])->name('store');
        Route::get('exportar', [GastoController::class, 'export'])->name('export');
        Route::get('exportar-pdf', [GastoController::class, 'exportPdf'])->name('export-pdf');
        Route::get('reportes/categorias', [ReporteGastoController::class, 'categorias'])->name('reportes.categorias');
        Route::get('reportes/resultado', [ReporteGastoController::class, 'resultado'])->name('reportes.resultado');

        Route::resource('categorias', CategoriaGastoController::class)
            ->parameters(['categorias' => 'categoria'])
            ->except('show');

        Route::get('{gasto}/editar', [GastoController::class, 'edit'])->whereNumber('gasto')->name('edit');
        Route::put('{gasto}', [GastoController::class, 'update'])->whereNumber('gasto')->name('update');
        Route::get('{gasto}/anular', [GastoController::class, 'anularView'])->whereNumber('gasto')->name('anular');
        Route::post('{gasto}/anular', [GastoController::class, 'anular'])->whereNumber('gasto')->name('anular.store');
    });

    // Camión: rutas, cargue / cierre de viajes y reporte semanal
    Route::prefix('camion')->name('camion.')->group(function () {
        Route::get('/', [ViajeCamionController::class, 'index'])->name('index');
        Route::get('cargar', [ViajeCamionController::class, 'create'])->name('create');
        Route::post('/', [ViajeCamionController::class, 'store'])->name('store');
        Route::get('reportes/semanal', [ReporteCamionController::class, 'semanal'])->name('reportes.semanal');

        Route::resource('rutas', RutaController::class)
            ->parameters(['rutas' => 'ruta'])
            ->except('show');

        Route::get('{viaje}', [ViajeCamionController::class, 'show'])->whereNumber('viaje')->name('show');
        Route::get('{viaje}/cerrar', [ViajeCamionController::class, 'cerrarView'])->whereNumber('viaje')->name('cerrar');
        Route::post('{viaje}/cerrar', [ViajeCamionController::class, 'cerrar'])->whereNumber('viaje')->name('cerrar.store');
        Route::post('{viaje}/anular', [ViajeCamionController::class, 'anular'])->whereNumber('viaje')->name('anular');
    });
});
