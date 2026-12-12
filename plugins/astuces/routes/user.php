<?php

use Illuminate\Support\Facades\Route;
use NovaPlugin\Astuces\Http\PreferenceController;
use NovaPlugin\Astuces\Http\VoteController;

Route::patch('/preference', [PreferenceController::class, 'update'])->name('preference');
Route::post('/vote', [VoteController::class, 'store'])->middleware('throttle:60,1,astuces-vote')->name('vote');
