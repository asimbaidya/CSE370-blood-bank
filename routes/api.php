<?php

declare(strict_types=1);

use App\Http\Controllers\Api\v1\DocsController;
use App\Http\Controllers\Api\v1\DonationController;
use App\Http\Controllers\Api\v1\HospitalController;
use App\Http\Controllers\Api\v1\SearchController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Enterprise API Routes (v1)
|--------------------------------------------------------------------------
*/

Route::get('/health', [HealthController::class, 'healthz']);
Route::get('/healthz', [HealthController::class, 'healthz']);
Route::get('/livez', [HealthController::class, 'livez']);
Route::get('/healthcheck', [HealthController::class, 'healthcheck']);

Route::prefix('v1')->group(function () {
    // API OpenAPI Specification Documentation Endpoint
    Route::get('/docs', [DocsController::class, 'index']);

    // Public Authentication Endpoints
    Route::prefix('auth')->group(function () {
        Route::post('/register', [RegisterController::class, 'register']);
        Route::post('/login', [LoginController::class, 'login']);
        Route::post('/admin/login', [LoginController::class, 'adminLogin']);
        Route::post('/logout', [LogoutController::class, 'logout']);
    });

    // Protected User Routes
    Route::middleware('role:user,admin')->group(function () {
        // User Profile & Management
        Route::get('/user/profile', [UserController::class, 'profile']);
        Route::get('/users', [UserController::class, 'index']);

        // Donation Management
        Route::post('/donations', [DonationController::class, 'store']);
        Route::get('/donations/inventory', [DonationController::class, 'inventory']);

        // Search Requests
        Route::get('/searches', [SearchController::class, 'index']);
        Route::post('/searches', [SearchController::class, 'store']);
        Route::post('/searches/{id}/resolve', [SearchController::class, 'resolve']);

        // Hospital Directory & Stock Levels
        Route::get('/hospitals', [HospitalController::class, 'index']);
        Route::get('/hospitals/{id}', [HospitalController::class, 'show']);
    });

    // Restricted Admin Routes
    Route::middleware('role:admin')->group(function () {
        Route::get('/admin/dashboard', function () {
            return response()->json(['success' => true, 'message' => 'Welcome Admin Dashboard']);
        });
    });
});
