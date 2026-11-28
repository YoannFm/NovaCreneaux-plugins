<?php

use Illuminate\Support\Facades\Route;
use NovaPlugin\Agenda\Http\AgendaController;

Route::get('/flux/{token}.ics', [AgendaController::class, 'feed'])->where('token', '[A-Za-z0-9]{40}')->name('feed');
