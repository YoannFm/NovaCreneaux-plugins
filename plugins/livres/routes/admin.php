<?php

use Illuminate\Support\Facades\Route;
use NovaPlugin\Livres\Http\AdminController;
use NovaPlugin\Livres\Http\BookController;
use NovaPlugin\Livres\Http\LoanController;

Route::get('/', [AdminController::class, 'index'])->name('index');
Route::put('/ressources/{resource}', [AdminController::class, 'saveCatalog'])->whereNumber('resource')->name('catalog');

Route::get('/recherche', [BookController::class, 'search'])->middleware('throttle:120,1,livres-search')->name('search');
Route::get('/isbn', [BookController::class, 'isbn'])->middleware('throttle:30,1,livres-isbn')->name('isbn');
Route::get('/isbn/couverture', [BookController::class, 'isbnCover'])->middleware('throttle:30,1,livres-isbn-cover')->name('isbn-cover');
Route::post('/ressources/{resource}/livres', [BookController::class, 'store'])->whereNumber('resource')->name('books.store');
Route::put('/livres/{book}', [BookController::class, 'update'])->whereNumber('book')->name('books.update');
Route::delete('/livres/{book}', [BookController::class, 'destroy'])->whereNumber('book')->name('books.destroy');
Route::delete('/exemplaires/{copy}', [BookController::class, 'destroyCopy'])->whereNumber('copy')->name('copies.destroy');
Route::get('/ressources/{resource}/export', [BookController::class, 'export'])->whereNumber('resource')->name('export');
Route::post('/ressources/{resource}/import', [BookController::class, 'import'])->whereNumber('resource')
    ->middleware('throttle:10,1,livres-import')->name('import');

Route::get('/comptes', [LoanController::class, 'users'])->middleware('throttle:60,1,livres-users')->name('users');
Route::post('/prets', [LoanController::class, 'store'])->name('loans.store');
Route::post('/prets/{loan}/remettre', [LoanController::class, 'handOver'])->whereNumber('loan')->name('loans.hand-over');
Route::post('/prets/{loan}/retour', [LoanController::class, 'giveBack'])->whereNumber('loan')->name('loans.return');
Route::post('/prets/{loan}/prolonger', [LoanController::class, 'extend'])->whereNumber('loan')->name('loans.extend');
Route::post('/prets/{loan}/annuler', [LoanController::class, 'cancel'])->whereNumber('loan')->name('loans.cancel');
