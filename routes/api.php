<?php

use App\Http\Controllers\Api\SyncController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    // Public real-time schedule & score feed
    Route::get('/live-schedule', [SyncController::class, 'liveSchedule']);
    Route::get('/live-display/{slug}', [SyncController::class, 'liveDisplay']);
    Route::get('/live-capture/{slug}', [SyncController::class, 'liveCapture']);

    // Protected push sync endpoints for local arena apps (tanding_2027_1 / seni_2027_1 / display_app / drowing818)
    Route::post('/sync/schedule', [SyncController::class, 'syncSchedule']);
    Route::post('/sync/score', [SyncController::class, 'syncScore']);
    Route::post('/sync/display', [SyncController::class, 'syncDisplay']);
    Route::post('/sync/display-capture', [SyncController::class, 'syncDisplayCapture']);
    Route::post('/sync/display-capture/stop', [SyncController::class, 'stopDisplayCapture']);

    // Interactive web endpoints
    Route::post('/var-logs', [SyncController::class, 'storeVarLog']);
    Route::post('/contact', [SyncController::class, 'storeContact']);
});
