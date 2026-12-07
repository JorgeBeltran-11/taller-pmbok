<?php

use App\Http\Controllers\EstadoController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/estado');
Route::get('/estado', EstadoController::class)->name('estado');
