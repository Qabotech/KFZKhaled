<?php

use App\Http\Controllers\Appointments\AppointmentPdfController;
use App\Http\Controllers\Appointments\CancelAppointmentController;
use App\Http\Controllers\PopupController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\SpaController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Pages (Vue SPA shell with server-rendered SEO meta)
|--------------------------------------------------------------------------
| The page key matches resources/js/data/seo.json and the Vue router.
*/

Route::get('/', [SpaController::class, 'show'])->defaults('page', 'home')->name('home');
Route::get('/impressum', [SpaController::class, 'show'])->defaults('page', 'impressum')->name('impressum');
Route::get('/datenschutz', [SpaController::class, 'show'])->defaults('page', 'datenschutz')->name('datenschutz');
Route::get('/agb', [SpaController::class, 'show'])->defaults('page', 'agb')->name('agb');
Route::get('/ueber-uns', [SpaController::class, 'show'])->defaults('page', 'ueberUns')->name('ueber-uns');
Route::get('/kontakt', [SpaController::class, 'show'])->defaults('page', 'kontakt')->name('kontakt');
Route::get('/leistungen', [SpaController::class, 'show'])->defaults('page', 'leistungen')->name('leistungen');

/*
|--------------------------------------------------------------------------
| Appointment booking ("Termin vereinbaren")
|--------------------------------------------------------------------------
| The wizard and the cancel page are Vue pages; data comes from routes/api.php.
| The cancel POST is authorised by the unguessable token (this group has no
| session/CSRF by design, see bootstrap/app.php).
*/

Route::name('appointments.')->group(function () {
    Route::get('/termin', [SpaController::class, 'show'])->defaults('page', 'termin')->name('wizard');

    Route::get('/termin/{token}/stornieren', [CancelAppointmentController::class, 'show'])
        ->whereUuid('token')
        ->name('cancel.show');

    // Appointment as PDF (download button for guests). Token = credential.
    Route::get('/termin/{token}/pdf', AppointmentPdfController::class)
        ->whereUuid('token')
        ->middleware('throttle:appointments-cancel')
        ->name('pdf');

    Route::post('/termin/{token}/stornieren', CancelAppointmentController::class)
        ->whereUuid('token')
        ->middleware('throttle:appointments-cancel')
        ->name('cancel');
});

/*
|--------------------------------------------------------------------------
| Customer account ("Mein Konto")
|--------------------------------------------------------------------------
| Cookie-free Vue pages; the session starts only when they call the account
| API (routes/customer.php, prefix /konto/api).
*/

Route::name('account.')->group(function () {
    Route::get('/konto', [SpaController::class, 'show'])->defaults('page', 'konto')->name('overview');
    Route::get('/konto/anmelden', [SpaController::class, 'show'])->defaults('page', 'kontoAnmelden')->name('login');
    Route::get('/konto/registrieren', [SpaController::class, 'show'])->defaults('page', 'kontoRegistrieren')->name('register');
    Route::get('/konto/passwort-vergessen', [SpaController::class, 'show'])->defaults('page', 'kontoPasswortVergessen')->name('password.forgot');
    Route::get('/konto/passwort-neu', [SpaController::class, 'show'])->defaults('page', 'kontoPasswortNeu')->name('password.reset');
});

// Image of the homepage popup (streamed from the "public" disk).
Route::get('/popup-bild/{popup}', [PopupController::class, 'image'])->name('popup.image');

/*
|--------------------------------------------------------------------------
| Legacy URLs → permanent redirects
|--------------------------------------------------------------------------
| The old static site served .html files. Keep inbound links and search
| rankings working.
*/

Route::permanentRedirect('/index.html', '/');
Route::permanentRedirect('/impressum.html', '/impressum');
Route::permanentRedirect('/datenschutz.html', '/datenschutz');
Route::permanentRedirect('/AGB.html', '/agb');
Route::permanentRedirect('/agb.html', '/agb');

// Former client-side partials that were publicly reachable.
Route::permanentRedirect('/nav.html', '/');
Route::permanentRedirect('/footer.html', '/');
Route::permanentRedirect('/head.html', '/');

// Anything else: real 404 status with the SPA "not found" page.
// Sitemap for search engines, built from resources/js/data/seo.json.
Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');

Route::fallback([SpaController::class, 'notFound']);
