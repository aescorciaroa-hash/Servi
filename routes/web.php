<?php

use App\Http\Controllers\Admin\BusinessVerificationController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\FlaggedChatController;
use App\Http\Controllers\Admin\PromotionPaymentController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\BusinessController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\DeliveryController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MapController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PromotionController;
use App\Http\Controllers\Provider\AvailabilityController;
use App\Http\Controllers\Provider\OrderPaymentController;
use App\Http\Controllers\Provider\ProductController;
use App\Http\Controllers\ReviewController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| DIRECTORIO PÚBLICO (invitados, clientes y proveedores)
|--------------------------------------------------------------------------
*/

Route::middleware('not.delivery')->group(function () {
    Route::get('/', [HomeController::class, 'index'])->name('home');
    Route::get('/map', [MapController::class, 'index'])->name('map');
    Route::get('/provider/{business}', [BusinessController::class, 'show'])->name('provider.show');
    Route::get('/register-business', [BusinessController::class, 'create'])->name('business.register');
    Route::post('/register-business', [BusinessController::class, 'store'])->name('business.store');
});

// Carrito de compras (guardado en la sesión)
Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
Route::post('/cart', [CartController::class, 'store'])->name('cart.store');
Route::patch('/cart/{product}', [CartController::class, 'update'])->name('cart.update');
Route::delete('/cart/{product}', [CartController::class, 'destroy'])->name('cart.destroy');

// "¿Te fue útil?" en las reseñas (se recuerda en la sesión)
Route::post('/reviews/{review}/like', [ReviewController::class, 'like'])->name('reviews.like');

require __DIR__.'/auth.php';

/*
|--------------------------------------------------------------------------
| CON SESIÓN INICIADA
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {
    // Compras (carrito y chat de ventas) con comprobante de pedido
    Route::post('/orders', [OrderController::class, 'store'])->middleware('role:client,provider')->name('orders.store');

    // Reseñas de los negocios
    Route::post('/provider/{business}/reviews', [ReviewController::class, 'store'])->middleware('role:client,provider')->name('reviews.store');

    // Chat con prestadores de servicios
    Route::get('/chat', [ChatController::class, 'show'])->middleware('role:client,provider')->name('chat');
    Route::post('/messages', [MessageController::class, 'store'])->middleware('role:client,provider')->name('messages.store');
    Route::post('/messages/{message}/pay', [MessageController::class, 'pay'])->middleware('role:client')->name('messages.pay');

    // Pautas publicitarias ($10.000 / 24h)
    Route::post('/promotions', [PromotionController::class, 'store'])->middleware('role:provider')->name('promotions.store');
});

/*
|--------------------------------------------------------------------------
| PANEL DEL PROVEEDOR (dueño del negocio)
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'role:provider'])->prefix('provider/{business}')->name('provider.')->group(function () {
    Route::patch('/availability', [AvailabilityController::class, 'update'])->name('availability.update');
    Route::patch('/products/{product}', [ProductController::class, 'update'])->name('products.update');
    Route::patch('/orders/{order}/payment', [OrderPaymentController::class, 'update'])->name('orders.payment');
});

/*
|--------------------------------------------------------------------------
| PANEL DEL DOMICILIARIO
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'role:delivery'])->group(function () {
    Route::get('/delivery', [DeliveryController::class, 'index'])->name('delivery.index');
    Route::patch('/delivery/orders/{order}', [DeliveryController::class, 'update'])->name('delivery.update');
});

/*
|--------------------------------------------------------------------------
| PANEL DE ADMINISTRACIÓN
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');

    Route::get('/negocios', [BusinessVerificationController::class, 'index'])->name('negocios');
    Route::put('/negocios/{business}', [BusinessVerificationController::class, 'update'])->name('negocios.update');
    Route::put('/pautas/{promotion}', [PromotionPaymentController::class, 'update'])->name('pautas.update');

    Route::get('/usuarios', [FlaggedChatController::class, 'index'])->name('usuarios');
    Route::put('/usuarios/{flaggedChat}', [FlaggedChatController::class, 'update'])->name('usuarios.update');

    Route::get('/reportes', [ReportController::class, 'index'])->name('reportes');

    Route::get('/ajustes', [SettingController::class, 'edit'])->name('ajustes');
    Route::put('/ajustes', [SettingController::class, 'update'])->name('ajustes.update');
});
