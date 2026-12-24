<?php

use App\Http\Controllers\BiodataController;
use App\Http\Controllers\SessionController;
use App\Http\Middleware\EnsureVisitor;
use Illuminate\Support\Facades\Route;

Route::get('/', [SessionController::class, 'home'])->name('home');
Route::post('/try', [SessionController::class, 'guest'])->middleware('throttle:20,1')->name('guest');
Route::view('/login', 'login')->middleware('guest')->name('login');
Route::post('/login', [SessionController::class, 'login'])->middleware('throttle:login');
Route::post('/leave', [SessionController::class, 'leave'])->name('leave');
Route::get('/setup/{token}', [SessionController::class, 'setup'])->middleware('throttle:20,1')->name('setup');
Route::post('/setup/{token}', [SessionController::class, 'completeSetup'])->middleware('throttle:20,1');

Route::middleware(EnsureVisitor::class)->prefix('biodata')->name('biodata.')->group(function () {
    Route::get('/', [BiodataController::class, 'index'])->name('index');
    Route::post('/', [BiodataController::class, 'store'])->middleware('throttle:uploads')->name('store');
    Route::get('/{id}', [BiodataController::class, 'show'])->name('show');
    Route::get('/{id}/photo', [BiodataController::class, 'photo'])->name('photo');
    Route::delete('/{id}', [BiodataController::class, 'destroy'])->name('destroy');
});

Route::redirect('/demo', '/'); // the old address
