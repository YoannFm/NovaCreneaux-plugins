<?php

use Illuminate\Support\Facades\Route;
use NovaPlugin\Livres\Http\AdminController;

Route::put('/limites', [AdminController::class, 'saveLimits'])->name('limits');
