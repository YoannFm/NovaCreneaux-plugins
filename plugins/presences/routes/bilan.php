<?php

use Illuminate\Support\Facades\Route;
use NovaPlugin\Presences\Http\AbsenceController;

Route::get('/absences', [AbsenceController::class, 'index'])->name('summary');
