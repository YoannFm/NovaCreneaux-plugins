<?php

use Illuminate\Support\Facades\Route;
use NovaPlugin\Affichage\Http\ScreenController;

Route::get('/{token}', [ScreenController::class, 'show'])->where('token', '[A-Za-z0-9]{40}')->name('screen');
