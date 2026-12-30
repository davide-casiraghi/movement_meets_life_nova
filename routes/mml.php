<?php

/**
 * Public pages of movementmeetslife.com, loaded by routes/web.php.
 * They have no domain, so that they work on any local or preview address: on the domain of
 * the physiotherapy website they give 404 (App\Listeners\KeepFisioDomainToItsPages).
 */

use App\Http\Controllers\BookATreatmentController;
use App\Http\Controllers\ContactMeController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\IntakeFormController;
use App\Http\Controllers\GlossaryController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InsightController;
use App\Http\Controllers\OrganizerController;
use App\Http\Controllers\PostCommentController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\StaticPageController;
use App\Http\Controllers\TagController;
use App\Http\Controllers\TeacherController;
use App\Http\Controllers\TestimonialController;
use App\Http\Controllers\WhatsAppController;
use Illuminate\Support\Facades\Route;
use Mcamara\LaravelLocalization\Facades\LaravelLocalization;
use Spatie\Honeypot\ProtectAgainstSpam;

Route::group(
    [
        'prefix' => LaravelLocalization::setLocale(),
        'middleware' => [ 'localeSessionRedirect', 'localizationRedirect', 'localeViewPath']
    ], function(){

    Route::name('postComments.')->group(function () {
        Route::post('/postComment', [PostCommentController::class, 'store'])->name('store')->middleware(ProtectAgainstSpam::class);
    });

    //Route::get('tag/{tagId}',[ TagController::class, 'show'])->name('tags.show');
    Route::get('glossaries/{glossary:slug}', [ GlossaryController::class, 'show'])->name('glossaries.show');

    Route::get('/contact', [ContactMeController::class, 'index'])->name('contact.index');
    Route::get('/whatsapp', [WhatsAppController::class, 'redirect'])->name('whatsapp');
    Route::post('/contact', [ContactMeController::class, 'store'])->name('contact.store')->middleware(ProtectAgainstSpam::class);

    Route::get('/', [ HomeController::class, 'index'])->name('home');
    Route::get(LaravelLocalization::transRoute('routes.blog'), [PostController::class, 'blog'])->name('posts.blog');
    Route::get('/posts/{post:slug}', [PostController::class, 'show'])->name('posts.show');
    Route::get('/insights/{insight}', [InsightController::class, 'show'])->name('insights.show');
    Route::get('/insightsFeed', [InsightController::class, 'feed'])->name('insightsFeed');
    Route::get('/tags/{tag:slug}', [TagController::class, 'show'])->name('tags.show');
    Route::get(LaravelLocalization::transRoute('routes.next-events'), [EventController::class, 'nextEvents'])->name('events.next');
    Route::get(LaravelLocalization::transRoute('routes.past-events'), [EventController::class, 'pastEvents'])->name('events.past');
    Route::get(LaravelLocalization::transRoute('routes.about-me'), [StaticPageController::class, 'aboutMe'])->name('staticPages.aboutMe');
    Route::get(LaravelLocalization::transRoute('routes.treatments-ilan-lev-method'), [StaticPageController::class, 'treatments'])->name('staticPages.treatments');
    Route::get('/learn-more-ilan-lev-method', [StaticPageController::class, 'treatmentsLearnMore'])->name('staticPages.treatmentsLearnMore');
    
    Route::get(LaravelLocalization::transRoute('routes.physiotherapy'), [StaticPageController::class, 'physiotherapy'])->name('staticPages.physiotherapy');
    
    Route::get('/contact-improvisation', [StaticPageController::class, 'contactImprovisation'])->name('staticPages.contactImprovisation');
    Route::get('/water-contact', [StaticPageController::class, 'waterContact'])->name('staticPages.waterContact');
    Route::get(LaravelLocalization::transRoute('routes.event'), [EventController::class, 'show'])->name('events.show');
    Route::get('/testimonials/create', [TestimonialController::class, 'create'])->name('testimonials.create');
    Route::post('/testimonials', [TestimonialController::class, 'store'])->name('testimonials.store')->middleware(ProtectAgainstSpam::class);;

    Route::get('/teachers/{teacher:slug}', [TeacherController::class, 'show'])->name('teachers.show');
    Route::get('/organizers/{organizer:slug}', [OrganizerController::class, 'show'])->name('organizers.show');

    // Intake form
    Route::get('/intake-form', [IntakeFormController::class, 'create'])->name('intakeForm.create');
    Route::post('/intake-form', [IntakeFormController::class, 'store'])->name('intakeForm.store')->middleware(ProtectAgainstSpam::class);;

    // Book a treatment
    Route::get(LaravelLocalization::transRoute('routes.book-a-treatment'), [BookATreatmentController::class, 'create'])->name('bookATreatment.create');
    Route::get(LaravelLocalization::transRoute('routes.book-a-treatment-old'), [BookATreatmentController::class, 'createOld'])->name('bookATreatment.createOld');
    Route::get('/book-a-treatment-confirmation', [BookATreatmentController::class, 'confirmed'])->name('bookATreatment.confirmed');


    });
