<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EventController;
use Illuminate\Support\Facades\Route;

Route::get('/', [EventController::class, 'index'])->name('home');
Route::get('/events/{event:slug}', [EventController::class, 'show'])->name('events.show');
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:6,1')->name('login.store');
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:6,1')->name('register.store');

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/events/{event:slug}/book', [BookingController::class, 'store'])->middleware('role:customer')->name('bookings.store');
    Route::get('/my-tickets', [BookingController::class, 'index'])->middleware('role:customer')->name('bookings.index');
    Route::get('/tickets/{booking:reference}', [BookingController::class, 'show'])->middleware('role:customer')->name('bookings.show');
    Route::get('/organizer/events', [EventController::class, 'manage'])->middleware('role:organizer,admin')->name('organizer.events');
    Route::get('/organizer/events/{event}/bookings', [EventController::class, 'bookings'])->middleware('role:organizer,admin')->name('organizer.events.bookings');
    Route::post('/organizer/events', [EventController::class, 'store'])->middleware('role:organizer,admin')->name('organizer.events.store');
    Route::put('/organizer/events/{event}', [EventController::class, 'update'])->middleware('role:organizer,admin')->name('organizer.events.update');
    Route::delete('/organizer/events/{event}', [EventController::class, 'destroy'])->middleware('role:organizer,admin')->name('organizer.events.destroy');
    Route::get('/admin', [DashboardController::class, 'admin'])->middleware('role:admin')->name('admin.dashboard');
    Route::post('/admin/categories', [DashboardController::class, 'storeCategory'])->middleware('role:admin')->name('admin.categories.store');
    Route::patch('/admin/bookings/{booking}/cancel', [BookingController::class, 'cancelByAdmin'])->middleware('role:admin')->name('admin.bookings.cancel');
    Route::patch('/admin/users/{user}/role', [DashboardController::class, 'updateRole'])->middleware('role:admin')->name('admin.users.role');
    Route::delete('/admin/users/{user}', [DashboardController::class, 'destroyUser'])->middleware('role:admin')->name('admin.users.destroy');
});
