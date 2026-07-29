<?php

declare(strict_types=1);

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Enterprise API Routes (v1)
|--------------------------------------------------------------------------
*/

Route::get('/health', function () {
    return response()->json(['status' => 'healthy', 'timestamp' => now()->toIso8601String()]);
});

Route::prefix('v1')->group(function () {
    // Public Authentication Endpoints
    Route::prefix('auth')->group(function () {
        Route::post('/register', [RegisterController::class, 'register']);
        Route::post('/login', [LoginController::class, 'login']);
        Route::post('/admin/login', [LoginController::class, 'adminLogin']);
        Route::post('/logout', [LogoutController::class, 'logout']);
    });

    // Protected User Routes
    Route::middleware('role:user,admin')->group(function () {
        Route::get('/user/profile', [UserController::class, 'profile']);
        Route::get('/users', [UserController::class, 'index']);
    });

    // Restricted Admin Routes
    Route::middleware('role:admin')->group(function () {
        Route::get('/admin/dashboard', function () {
            return response()->json(['success' => true, 'message' => 'Welcome Admin Dashboard']);
        });
    });
});
