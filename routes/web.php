<?php

use App\Http\Controllers\ContactoController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/contactos');
Route::resource('contactos', ContactoController::class);
