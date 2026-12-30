<?php

use App\Http\Controllers\EventMediaController;
use App\Http\Controllers\EventPublisherController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\WebController;
use Illuminate\Support\Facades\Route;

Route::get('/', [WebController::class, 'home'])->name('home');
Route::get('/fitur', [WebController::class, 'fitur'])->name('fitur');
Route::get('/scoring', [WebController::class, 'scoring'])->name('scoring');
Route::get('/live-schedule', [WebController::class, 'liveSchedule'])->name('live-schedule');
Route::get('/live-display', [WebController::class, 'liveDisplayActive'])->name('live-display.active');
Route::get('/live-schedule/{slug}', [WebController::class, 'liveScheduleEvent'])->name('live-schedule.event');
Route::get('/live-schedule/{slug}/display', [WebController::class, 'liveDisplay'])->name('live-schedule.display');
Route::post('/live-schedule/{slug}/display/stop', [WebController::class, 'stopLiveDisplay'])->name('live-schedule.display.stop');
Route::get('/kejuaraan', [WebController::class, 'kejuaraan'])->name('kejuaraan');
Route::get('/kejuaraan/{slug}', [WebController::class, 'eventDetail'])->name('event.detail');
Route::get('/peringkat', [WebController::class, 'peringkat'])->name('peringkat');
Route::get('/peringkat/atlet/{id}', [WebController::class, 'atletDetail'])->name('atlet.detail');
Route::get('/berita', [WebController::class, 'berita'])->name('berita');
Route::get('/berita/{slug}', [WebController::class, 'beritaDetail'])->name('berita.detail');
Route::get('/tentang', [WebController::class, 'tentang'])->name('tentang');
Route::get('/sitemap.xml', [WebController::class, 'sitemap'])->name('sitemap');
Route::get('/media/file/{id}/{filename?}', [EventMediaController::class, 'show'])
    ->whereNumber('id')
    ->where('filename', '.*')
    ->name('media.file');

// Portal Terpadu (Super Admin, Admin 1 Event, Official Kontingen)
Route::get('/login', [PortalController::class, 'showLogin'])->name('login');
Route::post('/login', [PortalController::class, 'login'])->name('login.post');
Route::get('/auth/google', [PortalController::class, 'redirectToGoogle'])->name('auth.google');
Route::get('/auth/google/callback', [PortalController::class, 'handleGoogleCallback'])->name('auth.google.callback');
Route::get('/register', [PortalController::class, 'showRegister'])->name('register');
Route::post('/register', [PortalController::class, 'register'])->name('register.post');
Route::get('/lupa-kata-sandi', [PortalController::class, 'showForgotPassword'])->name('password.request');
Route::post('/lupa-kata-sandi', [PortalController::class, 'sendResetLink'])->name('password.email');
Route::get('/reset-kata-sandi/{token}', [PortalController::class, 'showResetPassword'])->name('password.reset');
Route::post('/reset-kata-sandi', [PortalController::class, 'resetPassword'])->name('password.update');
Route::post('/logout', [PortalController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [PortalController::class, 'dashboard'])->name('dashboard');
    Route::get('/dashboard/events', [PortalController::class, 'events'])->name('dashboard.events');
    Route::patch('/dashboard/profile', [PortalController::class, 'updateProfile'])->name('dashboard.profile.update');
    Route::patch('/dashboard/password', [PortalController::class, 'changeOwnPassword'])->name('dashboard.password.update');
    Route::post('/dashboard/athletes', [PortalController::class, 'storeAthlete'])->name('dashboard.athletes.store');
    Route::patch('/dashboard/athletes/verify-bulk', [PortalController::class, 'verifyBulk'])->name('dashboard.athletes.verify-bulk');
    Route::patch('/dashboard/athletes/{id}', [PortalController::class, 'updateAthlete'])->name('dashboard.athletes.update');
    Route::patch('/dashboard/athletes/{id}/verify', [PortalController::class, 'verifyAthlete'])->name('dashboard.athletes.verify');
    Route::delete('/dashboard/athletes/{id}', [PortalController::class, 'deleteAthlete'])->name('dashboard.athletes.destroy');
    Route::post('/dashboard/athletes/import-csv', [PortalController::class, 'importAthletesCsv'])->name('dashboard.athletes.import');
    Route::get('/dashboard/athletes/template-csv', [PortalController::class, 'downloadCsvTemplate'])->name('dashboard.athletes.template');
    Route::post('/dashboard/payments/collective', [PortalController::class, 'uploadCollectivePayment'])->name('dashboard.payments.collective');
    Route::patch('/dashboard/payments/verify-contingent', [PortalController::class, 'verifyContingentPayment'])->name('dashboard.payments.verify-contingent');
    Route::get('/dashboard/id-cards', [PortalController::class, 'idCards'])->name('dashboard.id-cards');
    Route::get('/dashboard/athlete-profiles/lookup', [PortalController::class, 'lookupAthleteProfile'])->name('dashboard.profiles.lookup');
    Route::get('/dashboard/export-csv', [PortalController::class, 'exportCsv'])->name('dashboard.export.csv');
    Route::post('/dashboard/events/{id}/reg-config', [PortalController::class, 'saveEventRegConfig'])->name('dashboard.events.reg-config');

    // Super Admin Only: Event Management, Instant Event Publisher & User/Role Management
    Route::get('/dashboard/event-publisher', [EventPublisherController::class, 'index'])->name('dashboard.publisher');
    Route::post('/dashboard/event-publisher/create', [EventPublisherController::class, 'storeEvent'])->name('dashboard.publisher.create');
    Route::post('/dashboard/event-publisher/update', [EventPublisherController::class, 'updateEvent'])->name('dashboard.publisher.update');
    Route::post('/dashboard/event-publisher/publish-recap', [EventPublisherController::class, 'publishRecap'])->name('dashboard.publisher.recap');
    Route::post('/dashboard/event-publisher/preview-excel', [EventPublisherController::class, 'previewExcel'])->name('dashboard.publisher.preview');
    Route::post('/dashboard/event-publisher/auto-detect', [EventPublisherController::class, 'autoDetect'])->name('dashboard.publisher.autodetect');
    Route::post('/dashboard/events', [PortalController::class, 'storeEvent'])->name('dashboard.events.store');
    Route::patch('/dashboard/events/{id}/status', [PortalController::class, 'updateEventStatus'])->name('dashboard.events.status');
    Route::delete('/dashboard/events/{id}', [PortalController::class, 'deleteEvent'])->name('dashboard.events.destroy');
    Route::post('/dashboard/users', [PortalController::class, 'storeUser'])->name('dashboard.users.store');
    Route::patch('/dashboard/users/{id}/reset-password', [PortalController::class, 'resetUserPassword'])->name('dashboard.users.reset-password');
    Route::delete('/dashboard/users/{id}', [PortalController::class, 'deleteUser'])->name('dashboard.users.destroy');
});
