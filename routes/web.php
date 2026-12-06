<?php

use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\PromotionController;
use App\Http\Controllers\Admin\ReservationController as AdminReservationController;
use App\Http\Controllers\Admin\SalesController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Kitchen\BoardController;
use App\Http\Controllers\OrderStatusController;
use App\Http\Controllers\PanelController;
use App\Http\Controllers\Site\HomeController;
use App\Http\Controllers\Site\MenuController;
use App\Http\Controllers\Site\OrderController as SiteOrderController;
use App\Http\Controllers\Site\ReservationController as SiteReservationController;
use App\Http\Middleware\EnsureRole;
use Illuminate\Support\Facades\Route;

// ── Página pública (sin iniciar sesión) ──────────────────────────────────────
Route::get('/', HomeController::class)->name('home');
Route::get('/menu/{category?}', MenuController::class)->where('category', '[a-z0-9-]+')->name('menu');
Route::post('/pedido', [SiteOrderController::class, 'store'])->middleware('throttle:10,1')->name('shop.order');
Route::post('/reservaciones', [SiteReservationController::class, 'store'])->middleware('throttle:10,1')->name('shop.reservation');
// Seguimiento del pedido: enlace firmado (no se puede adivinar el número de otra persona).
Route::middleware('signed')->group(function () {
    Route::get('/seguimiento/{order}', [SiteOrderController::class, 'track'])->name('shop.track');
    Route::get('/seguimiento/{order}/estado', [SiteOrderController::class, 'status'])->name('shop.track.status');
});

// ── Cada rol a su pantalla ───────────────────────────────────────────────────
Route::get('/panel', PanelController::class)->name('panel');

// ── Sesión ────────────────────────────────────────────────────────────────
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});
Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

// ── Cambio de estado (administrador o cocina; OrderService valida cada paso) ──
Route::middleware(['auth', EnsureRole::class.':admin,cocinero'])->group(function () {
    Route::post('/ordenes/{order}/estado', OrderStatusController::class)->name('orders.status');
});

// ── Administrador ─────────────────────────────────────────────────────────
Route::middleware(['auth', EnsureRole::class.':admin'])
    ->prefix('admin')->name('admin.')->group(function () {
        Route::get('/ordenes', [AdminOrderController::class, 'index'])->name('orders.index');
        Route::get('/ordenes/en-vivo', [AdminOrderController::class, 'live'])->name('orders.live');
        Route::get('/ordenes/historial', [AdminOrderController::class, 'history'])->name('orders.history');
        Route::get('/ordenes/nueva', [AdminOrderController::class, 'create'])->name('orders.create');
        Route::post('/ordenes', [AdminOrderController::class, 'store'])->name('orders.store');
        Route::get('/ordenes/{order}', [AdminOrderController::class, 'show'])->name('orders.show');
        Route::get('/ordenes/{order}/ticket', [AdminOrderController::class, 'ticket'])->name('orders.ticket');

        Route::get('/productos', [ProductController::class, 'index'])->name('products.index');
        Route::get('/productos/nuevo', [ProductController::class, 'create'])->name('products.create');
        Route::post('/productos', [ProductController::class, 'store'])->name('products.store');
        Route::get('/productos/{product}/editar', [ProductController::class, 'edit'])->name('products.edit');
        Route::put('/productos/{product}', [ProductController::class, 'update'])->name('products.update');
        Route::post('/productos/{product}/activar', [ProductController::class, 'toggle'])->name('products.toggle');
        Route::delete('/productos/{product}', [ProductController::class, 'destroy'])->name('products.destroy');

        Route::get('/promociones', [PromotionController::class, 'index'])->name('promotions.index');
        Route::get('/promociones/nueva', [PromotionController::class, 'create'])->name('promotions.create');
        Route::post('/promociones', [PromotionController::class, 'store'])->name('promotions.store');
        Route::get('/promociones/{promotion}/editar', [PromotionController::class, 'edit'])->name('promotions.edit');
        Route::put('/promociones/{promotion}', [PromotionController::class, 'update'])->name('promotions.update');
        Route::post('/promociones/{promotion}/activar', [PromotionController::class, 'toggle'])->name('promotions.toggle');
        Route::delete('/promociones/{promotion}', [PromotionController::class, 'destroy'])->name('promotions.destroy');

        Route::get('/reservaciones', [AdminReservationController::class, 'index'])->name('reservations.index');
        Route::put('/reservaciones/{reservation}', [AdminReservationController::class, 'update'])->name('reservations.update');

        Route::get('/ventas', [SalesController::class, 'index'])->name('sales.index');
    });

// ── Cocina ────────────────────────────────────────────────────────────────
Route::middleware(['auth', EnsureRole::class.':cocinero'])
    ->prefix('cocina')->name('kitchen.')->group(function () {
        Route::get('/', [BoardController::class, 'index'])->name('board');
        Route::get('/en-vivo', [BoardController::class, 'live'])->name('live');
        Route::get('/historial', [BoardController::class, 'history'])->name('history');
    });
