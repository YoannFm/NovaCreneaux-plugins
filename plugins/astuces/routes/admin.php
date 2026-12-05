<?php

use Illuminate\Support\Facades\Route;
use NovaPlugin\Astuces\Http\TipsController;

Route::get('/', [TipsController::class, 'index'])->name('index');
Route::post('/', [TipsController::class, 'store'])->name('store');
Route::get('/export', [TipsController::class, 'export'])->name('export');
Route::post('/import', [TipsController::class, 'import'])->middleware('throttle:10,1,astuces-import')->name('import');
Route::post('/declarees', [TipsController::class, 'toggleDeclared'])->name('declared.toggle');
Route::put('/declarees/texte', [TipsController::class, 'updateDeclared'])->name('declared.update');
Route::delete('/selection', [TipsController::class, 'destroySelection'])->name('destroy-selection');
Route::delete('/tout', [TipsController::class, 'destroyAll'])->name('destroy-all');
Route::put('/{tip}', [TipsController::class, 'update'])->whereNumber('tip')->name('update');
Route::patch('/{tip}', [TipsController::class, 'toggleCustom'])->whereNumber('tip')->name('custom.toggle');
Route::delete('/{tip}', [TipsController::class, 'destroy'])->whereNumber('tip')->name('destroy');
