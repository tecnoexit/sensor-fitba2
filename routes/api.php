<?php

use App\Http\Controllers\Api\IngestaController;
use App\Http\Controllers\Api\LiveController;
use App\Http\Controllers\Api\SeriesController;
use Illuminate\Support\Facades\Route;

Route::post('/recibir', IngestaController::class)
    ->middleware('throttle:120,1')
    ->name('api.recibir');

Route::get('/live', LiveController::class)->name('api.live');
Route::get('/series', SeriesController::class)->name('api.series');
