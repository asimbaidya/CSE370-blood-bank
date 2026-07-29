<?php

use Illuminate\Support\Facades\Route;

// Web routes
Route::get('/', function () {
    return view('welcome');
});
