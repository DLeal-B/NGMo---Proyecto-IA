<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DelincuentesController;
use App\Http\Controllers\Api\IncidentsController;
use App\Http\Controllers\Api\UsersController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login']);
Route::post('/register', [AuthController::class, 'register']);
Route::get('/session', [AuthController::class, 'session'])->middleware('ngmo.auth');
Route::delete('/session', [AuthController::class, 'logout']);

Route::get('/avisos', [IncidentsController::class, 'index']);
Route::get('/avisos/{id}', [IncidentsController::class, 'show'])->whereNumber('id');
Route::post('/avisos', [IncidentsController::class, 'store'])->middleware('ngmo.auth');
Route::patch('/avisos/{id}/verify', [IncidentsController::class, 'verify'])
    ->whereNumber('id')->middleware(['ngmo.auth', 'ngmo.role:policia']);
Route::put('/avisos/{id}', [IncidentsController::class, 'update'])
    ->whereNumber('id')->middleware(['ngmo.auth', 'ngmo.role:admin']);
Route::delete('/avisos/{id}', [IncidentsController::class, 'destroy'])
    ->whereNumber('id')->middleware(['ngmo.auth', 'ngmo.role:admin']);

Route::get('/users/active', [UsersController::class, 'active']);
Route::get('/delincuentes', [DelincuentesController::class, 'index']);
Route::post('/delincuentes', [DelincuentesController::class, 'store'])
    ->middleware(['ngmo.auth', 'ngmo.role:admin']);
