<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;

class HealthController extends Controller
{
    /**
     * Liveness probe endpoint (/livez).
     * Indicates whether the application container process is running.
     */
    public function livez(): JsonResponse
    {
        return response()->json([
            'status' => 'healthy',
            'liveness' => 'alive',
            'timestamp' => now()->toIso8601String(),
        ], 200);
    }

    /**
     * Detailed readiness/health check endpoint (/healthz and /healthcheck).
     * Verifies connectivity to PostgreSQL database and Redis cache.
     */
    public function healthz(): JsonResponse
    {
        $dbStatus = 'disconnected';
        $redisStatus = 'disconnected';
        $isHealthy = true;

        // PostgreSQL Database Connectivity Check
        try {
            DB::connection()->getPdo();
            $dbStatus = 'connected';
        } catch (\Throwable $e) {
            $isHealthy = false;
            $dbStatus = 'error: ' . $e->getMessage();
        }

        // Redis Cache Connectivity Check
        try {
            Redis::connection()->ping();
            $redisStatus = 'connected';
        } catch (\Throwable $e) {
            // If Redis ping fails, mark status; if database is fine we handle status reporting cleanly
            $redisStatus = 'error: ' . $e->getMessage();
        }

        $statusCode = $isHealthy ? 200 : 503;

        return response()->json([
            'status' => $isHealthy ? 'healthy' : 'unhealthy',
            'timestamp' => now()->toIso8601String(),
            'services' => [
                'database' => $dbStatus,
                'redis' => $redisStatus,
            ],
        ], $statusCode);
    }

    /**
     * Alias healthcheck route endpoint.
     */
    public function healthcheck(): JsonResponse
    {
        return $this->healthz();
    }
}
