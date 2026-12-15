<?php

use App\Http\Controllers\Admin\BusinessVerificationController;
use App\Http\Controllers\Admin\CommunityEventController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\RechargeController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SealController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\SponsorController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AdvertiseController;
use App\Http\Controllers\BusinessController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\ClassifiedController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MapController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\PromotionController;
use App\Http\Controllers\Provider\AvailabilityController;
use App\Http\Controllers\Provider\FeatureController;
use App\Http\Controllers\Provider\ProductController;
use App\Http\Controllers\Provider\ProfileController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\TourismController;
use App\Http\Controllers\WalletController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| DIRECTORIO PÚBLICO (invitados, clientes y negocios)
|--------------------------------------------------------------------------
| Comercity no vende ni cobra por las compras: conecta a la gente con los
| negocios (WhatsApp, llamada, cómo llegar) y mide esos contactos.
*/

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/map', [MapController::class, 'index'])->name('map');
// Fotos reducidas (se generan una vez y quedan guardadas en public/thumbs)
Route::get('/thumbs/{width}/{path}', \App\Http\Controllers\ThumbController::class)
    ->where(['width' => '[0-9]+', 'path' => \App\Support\Thumb::PATTERN.'\.webp'])
    ->name('thumb');
Route::get('/provider/{business}', [BusinessController::class, 'show'])->name('provider.show');
Route::get('/register-business', [BusinessController::class, 'create'])->name('business.register');
Route::post('/register-business', [BusinessController::class, 'store'])->middleware('throttle:10,1')->name('business.store');

// Medición de contactos (WhatsApp, llamada, cómo llegar)
Route::post('/contact/{business}', [ContactController::class, 'store'])->middleware('throttle:60,1')->name('contact.store');

// Guía turística: reservar por WhatsApp con código de referido
Route::get('/turismo', [TourismController::class, 'index'])->name('tourism.index');
Route::get('/turismo/{business}/reservar', [ContactController::class, 'referral'])->middleware('throttle:30,1')->name('tourism.referral');

// Clasificados y empleos
Route::get('/clasificados', [ClassifiedController::class, 'index'])->name('classifieds.index');
Route::get('/empleos', [ClassifiedController::class, 'jobs'])->name('jobs.index');

// Planes para anunciarse en Comercity
Route::get('/anunciate', [AdvertiseController::class, 'index'])->name('advertise');

// "¿Te fue útil?" en las reseñas (se recuerda en la sesión)
Route::post('/reviews/{review}/like', [ReviewController::class, 'like'])->middleware('throttle:30,1')->name('reviews.like');

require __DIR__.'/auth.php';

/*
|--------------------------------------------------------------------------
| CON SESIÓN INICIADA
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {
    // Reseñas de los negocios
    Route::post('/provider/{business}/reviews', [ReviewController::class, 'store'])->middleware(['role:client,provider', 'throttle:10,1'])->name('reviews.store');

    // Chat con los negocios (solo mensajes)
    // Modo cliente: el dueño usa la página como un cliente más con su misma cuenta
    Route::post('/modo-cliente', [\App\Http\Controllers\ClientModeController::class, 'enter'])->middleware('role:provider')->name('client-mode.enter');
    Route::post('/modo-negocio', [\App\Http\Controllers\ClientModeController::class, 'leave'])->middleware('role:provider')->name('client-mode.leave');
    Route::get('/chat', [ChatController::class, 'show'])->middleware('role:client,provider')->name('chat');
    Route::post('/messages', [MessageController::class, 'store'])->middleware(['role:client,provider', 'throttle:30,1'])->name('messages.store');

    // Mi cuenta del cliente: favoritos, mensajes, reseñas, clasificados y datos
    Route::get('/mi-cuenta', [\App\Http\Controllers\AccountController::class, 'index'])->middleware('role:client,provider')->name('account');
    Route::put('/mi-cuenta/datos', [\App\Http\Controllers\AccountController::class, 'update'])->middleware(['role:client,provider', 'throttle:10,1'])->name('account.update');
    Route::put('/mi-cuenta/clave', [\App\Http\Controllers\AccountController::class, 'password'])->middleware(['role:client,provider', 'throttle:5,1'])->name('account.password');
    Route::post('/favoritos/{business}', [\App\Http\Controllers\FavoriteController::class, 'toggle'])->middleware(['role:client,provider', 'throttle:60,1'])->name('favorites.toggle');

    // Saldo prepago: se recarga y con él se pagan destacados, pautas, sello y clasificados
    Route::get('/saldo', [WalletController::class, 'index'])->middleware('role:client,provider')->name('wallet.index');
    Route::post('/saldo/recargas', [WalletController::class, 'store'])->middleware(['role:client,provider', 'throttle:10,1'])->name('wallet.recharge');
    Route::post('/saldo/recargas/simulada', [WalletController::class, 'simulate'])->middleware(['role:client,provider', 'throttle:10,1'])->name('wallet.simulate');

    // Pautas en la portada (se pagan con saldo)
    Route::post('/promotions', [PromotionController::class, 'store'])->middleware('role:provider')->name('promotions.store');

    // Clasificados y empleos publicados por la comunidad
    Route::post('/clasificados', [ClassifiedController::class, 'store'])->middleware(['role:client,provider', 'throttle:10,1'])->name('classifieds.store');
    Route::post('/clasificados/{classified}/destacar', [ClassifiedController::class, 'feature'])->middleware('role:client,provider')->name('classifieds.feature');
    Route::delete('/clasificados/{classified}', [ClassifiedController::class, 'destroy'])->name('classifieds.destroy');
});

/*
|--------------------------------------------------------------------------
| PANEL DEL NEGOCIO (dueño)
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'role:provider'])->prefix('provider/{business}')->name('provider.')->group(function () {
    Route::patch('/availability', [AvailabilityController::class, 'update'])->name('availability.update');
    Route::post('/products', [ProductController::class, 'store'])->name('products.store');
    Route::patch('/products/{product}', [ProductController::class, 'update'])->name('products.update');
    Route::post('/products/{product}', [ProductController::class, 'save'])->name('products.save');
    Route::delete('/products/{product}', [ProductController::class, 'destroy'])->name('products.destroy');
    Route::put('/perfil', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/fotos', [ProfileController::class, 'photos'])->name('photos.update');
    Route::post('/galeria', [ProfileController::class, 'galleryStore'])->name('gallery.store');
    Route::delete('/galeria', [ProfileController::class, 'galleryDestroy'])->name('gallery.destroy');
    Route::post('/destacar', [FeatureController::class, 'feature'])->name('feature');
    Route::post('/sello', [FeatureController::class, 'seal'])->name('seal');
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
    Route::put('/sellos/{business}', [SealController::class, 'update'])->name('sellos.update');

    Route::get('/recargas', [RechargeController::class, 'index'])->name('recargas');
    Route::put('/recargas/{transaction}', [RechargeController::class, 'update'])->name('recargas.update');

    Route::get('/usuarios', [UserController::class, 'index'])->name('usuarios');
    Route::post('/usuarios/super-admins', [UserController::class, 'store'])->name('usuarios.store');

    Route::get('/patrocinios', [SponsorController::class, 'index'])->name('patrocinios');
    Route::post('/patrocinios', [SponsorController::class, 'store'])->name('patrocinios.store');
    Route::put('/patrocinios/{sponsor}', [SponsorController::class, 'update'])->name('patrocinios.update');
    Route::delete('/patrocinios/{sponsor}', [SponsorController::class, 'destroy'])->name('patrocinios.destroy');

    Route::get('/eventos', [CommunityEventController::class, 'index'])->name('eventos');
    Route::post('/eventos', [CommunityEventController::class, 'store'])->name('eventos.store');
    Route::delete('/eventos/{event}', [CommunityEventController::class, 'destroy'])->name('eventos.destroy');

    Route::get('/reportes', [ReportController::class, 'index'])->name('reportes');

    // Documentos privados (cédulas, RUT y comprobantes): solo el administrador los abre
    Route::get('/archivos/{file}', \App\Http\Controllers\Admin\PrivateFileController::class)->name('archivos');

    Route::get('/ajustes', [SettingController::class, 'edit'])->name('ajustes');
    Route::put('/ajustes', [SettingController::class, 'update'])->name('ajustes.update');
});
