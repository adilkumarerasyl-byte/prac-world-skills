<?php

use App\Http\Controllers\Api\AuthApiController;
use App\Http\Controllers\Api\EventApiController;
use App\Http\Controllers\Api\RegistrationApiController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::prefix('v1')->group(function () {
    // B1: Events overview
    Route::get('/events', [EventApiController::class, 'index']);

    // B2: Event detail
    Route::get('/organizers/{organizerSlug}/events/{eventSlug}', [EventApiController::class, 'show']);

    // B3: Attendee login & logout
    Route::post('/login', [AuthApiController::class, 'login']);
    Route::post('/logout', [AuthApiController::class, 'logout']);

    // B4: Event registration & user registrations
    Route::post('/organizers/{organizerSlug}/events/{eventSlug}/registration', [RegistrationApiController::class, 'store']);
    Route::get('/registrations', [RegistrationApiController::class, 'index']);
});
