<?php

use Illuminate\Support\Facades\Route;
use NovaPlugin\Statistiques\Http\ReportController;

Route::prefix('bilan')->name('report.')->controller(ReportController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::put('/comptes', 'updateAccounts')->name('accounts');
    Route::post('/adresses', 'storeExtra')->name('extra.store');
    Route::delete('/adresses/{recipient}', 'destroyExtra')->whereNumber('recipient')->name('extra.destroy');
    Route::post('/envoyer', 'sendNow')->name('send');
});
