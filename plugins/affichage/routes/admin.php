<?php

use Illuminate\Support\Facades\Route;
use NovaPlugin\Affichage\Http\ScreenController;

Route::get('/', [ScreenController::class, 'admin'])->name('index');
Route::post('/renouveler', [ScreenController::class, 'renew'])->name('renew');
