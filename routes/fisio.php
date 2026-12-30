<?php

/**
 * Pages of the physiotherapy website, iltuofisio.it: loaded by routes/web.php on its domain only,
 * with the names "fisio.*". The translated addresses are in resources/lang/<locale>/routes.php.
 */

use App\Http\Controllers\FisioController;
use App\Http\Controllers\PostCommentController;
use App\Http\Controllers\WhatsAppController;
use Illuminate\Support\Facades\Route;
use Mcamara\LaravelLocalization\Facades\LaravelLocalization;
use Spatie\Honeypot\ProtectAgainstSpam;

Route::group([
    'prefix' => LaravelLocalization::setLocale(),
    'middleware' => ['localeSessionRedirect', 'localizationRedirect', 'localeViewPath'],
], function () {
    Route::get('/', [FisioController::class, 'home'])->name('home');
    Route::get(LaravelLocalization::transRoute('routes.fisio-services'), [FisioController::class, 'services'])->name('services');
    Route::get(LaravelLocalization::transRoute('routes.fisio-home-visits'), [FisioController::class, 'homeVisits'])->name('homeVisits');
    Route::get(LaravelLocalization::transRoute('routes.fisio-prices'), [FisioController::class, 'prices'])->name('prices');
    Route::get(LaravelLocalization::transRoute('routes.fisio-about'), [FisioController::class, 'about'])->name('about');
    Route::get(LaravelLocalization::transRoute('routes.fisio-booking'), [FisioController::class, 'booking'])->name('booking');
    Route::get(LaravelLocalization::transRoute('routes.fisio-privacy'), [FisioController::class, 'privacy'])->name('privacy');

    Route::get(LaravelLocalization::transRoute('routes.fisio-articles'), [FisioController::class, 'articles'])->name('articles');
    Route::get(LaravelLocalization::transRoute('routes.fisio-article'), [FisioController::class, 'article'])->name('article');
    Route::post('/comments', [PostCommentController::class, 'store'])->name('comments.store')->middleware(ProtectAgainstSpam::class);

    Route::get(LaravelLocalization::transRoute('routes.fisio-contact'), [FisioController::class, 'contact'])->name('contact');
    Route::post('/contact', [FisioController::class, 'storeContact'])->name('contact.store')->middleware(ProtectAgainstSpam::class);
    Route::get('/whatsapp', [WhatsAppController::class, 'redirect'])->name('whatsapp');
});
