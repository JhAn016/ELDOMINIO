<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ProductoController;
use App\Http\Controllers\Api\ClienteController;
use App\Http\Controllers\Api\ProveedorController;
use App\Http\Controllers\Api\VentaController;
use App\Http\Controllers\Api\AlquilerController;
use App\Http\Controllers\Api\CotizacionController;
use App\Http\Controllers\Api\CajaController;
use App\Http\Controllers\Api\ReporteController;
use App\Http\Controllers\Api\ConfigController;
use App\Http\Controllers\Api\CompraController;
use App\Http\Controllers\Api\DevolucionController;

// Auth
Route::post('/login',            [AuthController::class, 'login']);
Route::post('/cambiar-password', [AuthController::class, 'cambiarPassword']);

// Ping
Route::get('/ping', function() {
    return response()->json(['ok' => true, 'data' => ['status' => 'online']]);
});

// Rutas específicas ANTES de apiResource
Route::get('productos/stock-critico', [ProductoController::class, 'stockCritico']);
Route::patch('productos/{id}/stock',  [ProductoController::class, 'ajustarStock']);
Route::patch('ventas/{id}/anular',    [VentaController::class, 'anular']);
Route::patch('alquileres/{id}/devolver', [AlquilerController::class, 'devolver']);
Route::patch('alquileres/{id}/prorroga', [AlquilerController::class, 'prorroga']);
Route::patch('alquileres/{id}/estado', [AlquilerController::class, 'cambiarEstado']);
Route::get('caja/descuadre',          [CajaController::class, 'descuadre']);

// Recursos CRUD
Route::apiResource('usuarios',     \App\Http\Controllers\Api\UsuarioController::class);
Route::apiResource('clientes',     ClienteController::class);
Route::apiResource('proveedores',  ProveedorController::class);
Route::apiResource('productos',    ProductoController::class);
Route::apiResource('ventas',       VentaController::class);
Route::apiResource('alquileres',   AlquilerController::class);
Route::apiResource('cotizaciones', CotizacionController::class);

// Caja
Route::get('caja',              [CajaController::class, 'index']);
Route::post('caja',             [CajaController::class, 'operar']);
Route::get('movimientos-caja',  [CajaController::class, 'movimientos']);
Route::post('movimientos-caja', [CajaController::class, 'crearMovimiento']);

// Reportes
Route::get('reportes/dashboard', [ReporteController::class, 'dashboard']);
Route::get('reportes/ventas',    [ReporteController::class, 'ventas']);
Route::get('reportes/graficos',  [ReporteController::class, 'graficos']);

// Configuración
Route::get('config',  [ConfigController::class, 'index']);
Route::post('config', [ConfigController::class, 'guardar']);

// Compras
Route::get('compras',  [CompraController::class, 'index']);
Route::post('compras', [CompraController::class, 'store']);

// Devoluciones
Route::get('devoluciones',  [DevolucionController::class, 'index']);
Route::post('devoluciones', [DevolucionController::class, 'store']);

