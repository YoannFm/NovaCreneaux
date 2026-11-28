<?php

use Illuminate\Support\Facades\Route;

Route::get('/', fn () => view('hooks::mine', ['count' => request()->user()->reservations()->count()]))->name('mine');
