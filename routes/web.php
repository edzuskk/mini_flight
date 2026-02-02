<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/api/data', [App\Http\Controllers\ApiController::class, 'fetchData']);Route::get('/api/opensky', [App\Http\Controllers\ApiController::class, 'opensky']);