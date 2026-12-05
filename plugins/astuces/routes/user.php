<?php

use Illuminate\Support\Facades\Route;
use NovaPlugin\Astuces\Http\PreferenceController;

Route::patch('/preference', [PreferenceController::class, 'update'])->name('preference');
