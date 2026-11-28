<?php

use Illuminate\Support\Facades\Route;

Route::get('/etat', fn () => response()->json(['ok' => true]))->name('state');
