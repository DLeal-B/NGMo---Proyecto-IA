<?php

use App\Http\Controllers\NgmoController;
use Illuminate\Support\Facades\Route;

Route::get('/', [NgmoController::class, 'index'])->name('home');
Route::get('/ngmo.css', [NgmoController::class, 'styles'])->name('ngmo.styles');
Route::get('/ngmo.js', [NgmoController::class, 'script'])->name('ngmo.script');
Route::post('/login', [NgmoController::class, 'login'])->name('login');
Route::post('/register', [NgmoController::class, 'register'])->name('register');
Route::post('/logout', [NgmoController::class, 'logout'])
    ->middleware('ngmo.auth')->name('logout');

Route::middleware('ngmo.auth')->group(function (): void {
    Route::post('/avisos', [NgmoController::class, 'store'])->name('incidents.store');
    Route::patch('/avisos/{id}/verify', [NgmoController::class, 'verify'])
        ->whereNumber('id')->middleware('ngmo.role:policia')->name('incidents.verify');
    Route::put('/avisos/{id}', [NgmoController::class, 'update'])
        ->whereNumber('id')->middleware('ngmo.role:admin')->name('incidents.update');
    Route::delete('/avisos/{id}', [NgmoController::class, 'destroy'])
        ->whereNumber('id')->middleware('ngmo.role:admin')->name('incidents.destroy');
});
