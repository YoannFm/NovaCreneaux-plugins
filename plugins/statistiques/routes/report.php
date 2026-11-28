<?php

use Illuminate\Support\Facades\Route;
use NovaPlugin\Statistiques\Http\ReportController;

Route::prefix('bilan')->name('report.')->controller(ReportController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::put('/comptes', 'updateAccounts')->name('accounts');
    Route::post('/adresses', 'storeExtra')->name('extra.store');
    Route::delete('/adresses/{recipient}', 'destroyExtra')->whereNumber('recipient')->name('extra.destroy');
    // Chaque clic envoie des e-mails : un double clic ou une page rechargee n'en envoie pas des dizaines
    Route::post('/envoyer', 'sendNow')->middleware('throttle:3,1,statistiques-send')->name('send');
});
