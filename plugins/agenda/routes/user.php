<?php

use Illuminate\Support\Facades\Route;
use NovaPlugin\Agenda\Http\AgendaController;

Route::get('/', [AgendaController::class, 'index'])->name('index');
Route::post('/renouveler', [AgendaController::class, 'renew'])->name('renew');
