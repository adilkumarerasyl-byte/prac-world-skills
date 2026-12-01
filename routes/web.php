<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ChannelController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RoomController;
use App\Http\Controllers\SessionController;
use App\Http\Controllers\TicketController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('login'));

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');

Route::middleware('organizer.auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // A2: Events
    Route::get('/events', [EventController::class, 'index'])->name('events.index');
    Route::get('/events/create', [EventController::class, 'create'])->name('events.create');
    Route::post('/events', [EventController::class, 'store'])->name('events.store');
    Route::get('/events/{event}', [EventController::class, 'show'])->name('events.show');
    Route::get('/events/{event}/edit', [EventController::class, 'edit'])->name('events.edit');
    Route::put('/events/{event}', [EventController::class, 'update'])->name('events.update');

    // A3: Tickets
    Route::get('/events/{event}/tickets/create', [TicketController::class, 'create'])->name('tickets.create');
    Route::post('/events/{event}/tickets', [TicketController::class, 'store'])->name('tickets.store');

    // A4: Sessions
    Route::get('/events/{event}/sessions/create', [SessionController::class, 'create'])->name('sessions.create');
    Route::post('/events/{event}/sessions', [SessionController::class, 'store'])->name('sessions.store');
    Route::get('/events/{event}/sessions/{session}/edit', [SessionController::class, 'edit'])->name('sessions.edit');
    Route::put('/events/{event}/sessions/{session}', [SessionController::class, 'update'])->name('sessions.update');

    // A5: Channels
    Route::get('/events/{event}/channels/create', [ChannelController::class, 'create'])->name('channels.create');
    Route::post('/events/{event}/channels', [ChannelController::class, 'store'])->name('channels.store');

    // A6: Rooms
    Route::get('/events/{event}/rooms/create', [RoomController::class, 'create'])->name('rooms.create');
    Route::post('/events/{event}/rooms', [RoomController::class, 'store'])->name('rooms.store');

    // A7: Room Capacity Report
    Route::get('/events/{event}/reports/capacity', [ReportController::class, 'capacity'])->name('reports.capacity');
});