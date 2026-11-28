<?php

use Illuminate\Support\Facades\Route;
use NovaPlugin\Attente\Http\WaitingListController;

Route::get('/', [WaitingListController::class, 'index'])->name('index');
Route::post('/', [WaitingListController::class, 'store'])->name('store');
Route::delete('/{entry}', [WaitingListController::class, 'destroy'])->whereNumber('entry')->name('destroy');
