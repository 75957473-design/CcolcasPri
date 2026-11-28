<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\Delivery\DeliveryOrderController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\Seller\SellerOrderController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

// Ruta principal - Página de inicio catálogo CColcas
Route::get('/', [HomeController::class, 'index'])->name('home');

// Rutas API para búsqueda en tiempo real y filtrado AJAX
Route::prefix('api')->group(function () {
    Route::get('/buscar', [HomeController::class, 'buscar'])->name('api.buscar');
    Route::get('/categoria/{categoria}', [HomeController::class, 'categoria'])->name('api.categoria');
});

// Rutas de Autenticación (HU-002)
Route::middleware('guest')->group(function () {
    // Login
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.post');

    // Registro
    Route::get('/register', [RegisterController::class, 'showRegistrationForm'])->name('register');
    Route::post('/register', [RegisterController::class, 'register'])->name('register.post');
});

// Logout (requiere autenticación)
Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
});

// ========================
// HU-003: CARRITO DE COMPRAS
// ========================
Route::prefix('cart')->name('cart.')->group(function () {
    // Públicas (visitantes + autenticados)
    Route::get('/', [CartController::class, 'index'])->name('index');
    Route::get('/count', [CartController::class, 'count'])->name('count');
    Route::post('/add', [CartController::class, 'store'])->name('add');

    // Solo autenticados (requieren MySQL)
    Route::middleware('auth')->group(function () {
        Route::put('/update/{productId}', [CartController::class, 'update'])->name('update');
        Route::post('/increment/{productId}', [CartController::class, 'increment'])->name('increment');
        Route::post('/decrement/{productId}', [CartController::class, 'decrement'])->name('decrement');
        Route::delete('/remove/{productId}', [CartController::class, 'destroy'])->name('remove');
        Route::post('/clear', [CartController::class, 'clear'])->name('clear');
    });
});

// ========================
// HU-003: PEDIDOS (PRE-PAGO)
// ========================
Route::middleware('auth')->prefix('orders')->name('orders.')->group(function () {
    Route::get('/', [OrderController::class, 'index'])->name('index');
    Route::get('/{order}/summary', [OrderController::class, 'summary'])->name('summary');
    Route::post('/create', [OrderController::class, 'store'])->name('create');
    Route::get('/{order}', [OrderController::class, 'show'])->name('show');
});

// ========================
// HU-004: PANEL DE VENDEDOR
// ========================
Route::middleware(['auth', 'seller'])->prefix('vendedor')->name('vendedor.')->group(function () {
    Route::get('/pedidos-pendientes', [SellerOrderController::class, 'pending'])->name('pedidos.pendientes');
    Route::get('/pedidos-aceptados', [SellerOrderController::class, 'accepted'])->name('pedidos.aceptados');
    Route::patch('/pedidos/{order}/aceptar', [SellerOrderController::class, 'accept'])->name('pedidos.aceptar');
});

// ========================
// HU-005: PANEL DE REPARTIDOR
// ========================
Route::middleware(['auth', 'delivery'])->prefix('repartidor')->name('repartidor.')->group(function () {
    Route::get('/entregas-pendientes', [DeliveryOrderController::class, 'index'])->name('entregas.pendientes');
    Route::get('/entregas-completadas', [DeliveryOrderController::class, 'history'])->name('entregas.completadas');
    Route::patch('/pedidos/{order}/confirmar-entrega', [DeliveryOrderController::class, 'deliver'])->name('entregas.confirmar');
});