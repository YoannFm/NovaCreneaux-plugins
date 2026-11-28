<?php

use Illuminate\Support\Facades\Route;
use NovaPlugin\Presences\Http\AttendanceController;
use NovaPlugin\Presences\Http\ExportController;

Route::get('/', [AttendanceController::class, 'index'])->name('index');
Route::post('/', [AttendanceController::class, 'store'])->name('store');
Route::get('/export', ExportController::class)->name('export');
