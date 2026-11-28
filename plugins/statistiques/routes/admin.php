<?php

use Illuminate\Support\Facades\Route;
use NovaPlugin\Statistiques\Http\StatisticsController;

Route::get('/', [StatisticsController::class, 'index'])->name('index');
Route::get('/export', [StatisticsController::class, 'export'])->name('export');
