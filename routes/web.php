<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GoogleController;
use App\Http\Controllers\RoomController;
use App\Http\Controllers\RoomImageController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', [RoomController::class, 'home'])->name('home');
Route::view('/about', 'about')->name('about');
Route::get('/auth/google', [GoogleController::class, 'redirect'])->middleware('guest')->name('google.redirect');
Route::get('/auth/google/callback', [GoogleController::class, 'callback'])->name('google.callback');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/auth/google/link', [GoogleController::class, 'link'])->name('google.link');
    Route::post('/notifications/read', [DashboardController::class, 'markAllRead'])
        ->middleware('admin')->name('notifications.read');
    Route::resource('users', UserController::class)->except('show')->middleware('admin');

    Route::get('/rooms', [RoomController::class, 'index'])->name('rooms.index');
    Route::get('/rooms/search', [RoomController::class, 'search'])->name('rooms.search');
    Route::get('/rooms/create', [RoomController::class, 'create'])->name('rooms.create');
    Route::post('/rooms', [RoomController::class, 'store'])->name('rooms.store');
    Route::post('/rooms/{room}/images', [RoomImageController::class, 'store'])->whereNumber('room')->name('rooms.images.store');
    Route::delete('/room-images/{roomImage}', [RoomImageController::class, 'destroy'])->whereNumber('roomImage')->name('room-images.destroy');
    Route::get('/rooms/{room}/edit', [RoomController::class, 'edit'])->whereNumber('room')->name('rooms.edit');
    Route::put('/rooms/{room}', [RoomController::class, 'update'])->whereNumber('room')->name('rooms.update');
    Route::delete('/rooms/{room}', [RoomController::class, 'destroy'])->whereNumber('room')->name('rooms.destroy');
    Route::get('/rooms/{room}', [RoomController::class, 'show'])
        ->where('room', '[a-z0-9-]+')
        ->name('rooms.show');

    Route::redirect('/room', '/rooms')->name('rooms.legacy');
});
