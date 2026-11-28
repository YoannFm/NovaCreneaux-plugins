<?php

use Illuminate\Support\Facades\Route;
use NovaPlugin\Presences\Http\AttendanceController;

Route::get('/', [AttendanceController::class, 'index'])->name('index');
Route::post('/', [AttendanceController::class, 'store'])->name('store');
