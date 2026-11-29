<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CartController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\SellerOrderController;
use App\Http\Controllers\Api\DeliveryOrderController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// ========================
// HU-001: CATÁLOGO DE PRODUCTOS (Público)
// ========================
Route::prefix('productos')->name('api.productos.')->group(function () {
    Route::get('/', [ProductController::class, 'index'])->name('index');           // Listar con filtros, paginación
    Route::get('/destacados', [ProductController::class, 'featured'])->name('featured'); // Productos destacados
    Route::get('/categorias', [ProductController::class, 'categories'])->name('categories'); // Categorías oficiales
    Route::get('/{product}', [ProductController::class, 'show'])->name('show');    // Detalle de producto
});

// ========================
// HU-002: AUTENTICACIÓN (Público para registro/login)
// ========================
Route::prefix('auth')->name('api.auth.')->group(function () {
    Route::post('/registro', [AuthController::class, 'register'])->name('register');
    Route::post('/login', [AuthController::class, 'login'])->name('login');
    
    // Rutas protegidas (requieren sesión)
    Route::middleware('auth')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('/me', [AuthController::class, 'me'])->name('me');
    });
});

// ========================
// HU-003: CARRITO Y PEDIDOS (Requieren autenticación)
// ========================
Route::middleware('auth')->prefix('cart')->name('api.cart.')->group(function () {
    Route::get('/', [CartController::class, 'index'])->name('index');           // Resumen del carrito
    Route::get('/count', [CartController::class, 'count'])->name('count');     // Conteo para badge
    Route::post('/', [CartController::class, 'store'])->name('store');         // Agregar item
    Route::put('/{productId}', [CartController::class, 'update'])->name('update'); // Actualizar cantidad
    Route::post('/{productId}/increment', [CartController::class, 'increment'])->name('increment'); // Incrementar
    Route::post('/{productId}/decrement', [CartController::class, 'decrement'])->name('decrement'); // Decrementar
    Route::delete('/{productId}', [CartController::class, 'destroy'])->name('destroy'); // Eliminar item
    Route::post('/clear', [CartController::class, 'clear'])->name('clear');    // Vaciar carrito
});

Route::middleware('auth')->prefix('orders')->name('api.orders.')->group(function () {
    Route::get('/', [OrderController::class, 'index'])->name('index');         // Listar pedidos del usuario
    Route::post('/', [OrderController::class, 'store'])->name('store');        // Crear pedido pre-pago
    Route::get('/{order}', [OrderController::class, 'show'])->name('show');    // Detalle de pedido
    Route::get('/{order}/summary', [OrderController::class, 'summary'])->name('summary'); // Resumen
});

// ========================
// HU-004: PANEL VENDEDOR (Requiere rol vendedor)
// ========================
Route::middleware(['auth', 'seller'])->prefix('seller')->name('api.seller.')->group(function () {
    Route::get('/orders/pending', [SellerOrderController::class, 'pending'])->name('orders.pending');
    Route::get('/orders/accepted', [SellerOrderController::class, 'accepted'])->name('orders.accepted');
    Route::patch('/orders/{order}/accept', [SellerOrderController::class, 'accept'])->name('orders.accept');
});

// ========================
// HU-005: PANEL REPARTIDOR (Requiere rol repartidor/admin)
// ========================
Route::middleware(['auth', 'delivery'])->prefix('delivery')->name('api.delivery.')->group(function () {
    Route::get('/orders/pending', [DeliveryOrderController::class, 'pending'])->name('orders.pending');
    Route::get('/orders/completed', [DeliveryOrderController::class, 'completed'])->name('orders.completed');
    Route::patch('/orders/{order}/deliver', [DeliveryOrderController::class, 'deliver'])->name('orders.deliver');
});