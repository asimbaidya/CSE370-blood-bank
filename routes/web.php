<?php

declare(strict_types=1);

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\HealthController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Enterprise Web Routes
|--------------------------------------------------------------------------
*/

// Health Check & Probe Endpoints
Route::get('/healthz', [HealthController::class, 'healthz']);
Route::get('/livez', [HealthController::class, 'livez']);
Route::get('/healthcheck', [HealthController::class, 'healthcheck']);

// RFC 9116 Security Policy Endpoint
Route::get('/.well-known/security.txt', function () {
    $path = public_path('.well-known/security.txt');
    if (file_exists($path)) {
        return response(file_get_contents($path), 200, ['Content-Type' => 'text/plain; charset=utf-8']);
    }
    return response("Contact: mailto:security@cse370bloodbank.org\nExpires: 2027-12-31T23:59:59.000Z\nPreferred-Languages: en\n", 200, ['Content-Type' => 'text/plain; charset=utf-8']);
});

Route::get('/', function () {
    return view('welcome');
});

Route::get('/login', function () {
    return response('Login Form', 200);
})->name('login');

Route::middleware('web')->group(function () {
    Route::post('/register', [RegisterController::class, 'register']);
    Route::post('/login', [LoginController::class, 'login']);
    Route::post('/logout', [LogoutController::class, 'logout']);
});
