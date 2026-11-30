<?php

use App\Http\Controllers\StationController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'station');
Route::prefix('station')->controller(StationController::class)->group(function () {
    Route::get('/session', 'session');
    Route::post('/login', 'login');
    Route::post('/logout', 'logout');
    Route::post('/password', 'password');
    Route::get('/snapshot', 'snapshot');
    Route::post('/changes', 'changes');
    Route::get('/sqlite', 'sqlite');
    Route::post('/restore', 'restore');
});
