<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\HomeController;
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

// Rutas adicionales para futuro carrito/checkout
Route::prefix('carrito')->name('carrito.')->group(function () {
    // Route::get('/', [CartController::class, 'index'])->name('index');
    // Route::post('/agregar', [CartController::class, 'agregar'])->name('agregar');
    // Route::delete('/eliminar/{id}', [CartController::class, 'eliminar'])->name('eliminar');
});

// Rutas de autenticación (Laravel Breeze/Fortify si se instala)
// require __DIR__.'/auth.php';