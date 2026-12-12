<?php

use App\Http\Controllers\Api\V1\ApplicationController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\EoEventController;
use App\Http\Controllers\Api\V1\EventController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function (): void {
    // Autentikasi Token (Sanctum) — rate limit lebih ketat di login
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:5,1')
        ->name('login');

    // Katalog Event Publik (read-only)
    Route::middleware('throttle:api')->group(function (): void {
        Route::get('/events', [EventController::class, 'index'])->name('events.index');
        Route::get('/events/{event}', [EventController::class, 'show'])->whereNumber('event')->name('events.show');
    });

    // Endpoint Terproteksi Token Sanctum
    Route::middleware(['auth:sanctum', 'verified', 'throttle:api'])->group(function (): void {
        Route::get('/me', [AuthController::class, 'me'])->name('me');
        Route::post('/logout', [AuthController::class, 'logout'])->withoutMiddleware('verified')->name('logout');
        Route::post('/logout-all', [AuthController::class, 'logoutAll'])->withoutMiddleware('verified')->name('logout-all');

        // Lamaran Volunteer (dengan Token Abilities + Idempotency Key di POST)
        Route::get('/applications', [ApplicationController::class, 'index'])
            ->middleware('abilities:applications:read')
            ->name('applications.index');
        Route::get('/applications/{application}', [ApplicationController::class, 'show'])
            ->whereNumber('application')
            ->middleware('abilities:applications:read')
            ->name('applications.show');
        Route::post('/applications', [ApplicationController::class, 'store'])
            ->middleware(['abilities:applications:write', 'idempotent'])
            ->name('applications.store');

        // Manajemen Event EO (RESTful apiResource + Policy + Token Abilities)
        Route::prefix('eo')->name('eo.')->middleware('abilities:events:write')->group(function (): void {
            Route::apiResource('events', EoEventController::class);
        });
    });
});
