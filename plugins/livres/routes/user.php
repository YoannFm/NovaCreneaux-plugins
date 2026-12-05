<?php

use Illuminate\Support\Facades\Route;
use NovaPlugin\Livres\BookCovers;
use NovaPlugin\Livres\Http\ShelfController;

Route::get('/', [ShelfController::class, 'index'])->name('index');
Route::get('/couvertures/{address}', [ShelfController::class, 'cover'])->where('address', BookCovers::ADDRESS)->name('cover');
Route::get('/recherche', [ShelfController::class, 'search'])->middleware('throttle:120,1,livres-shelf-search')->name('search');
Route::post('/livres/{book}/reserver', [ShelfController::class, 'reserve'])->whereNumber('book')->middleware('throttle:20,1,livres-reserve')->name('reserve');
Route::post('/reservations/{loan}/annuler', [ShelfController::class, 'cancel'])->whereNumber('loan')->name('cancel');
