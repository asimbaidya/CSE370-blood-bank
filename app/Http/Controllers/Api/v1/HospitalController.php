<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Services\HospitalService;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Enterprise API v1 Hospital Directory Controller
 * Provides endpoints for searching hospitals and viewing blood stock inventories.
 */
class HospitalController extends Controller
{
    public function __construct(
        protected HospitalService $hospitalService
    ) {}

    /**
     * List all registered hospitals with aggregated blood stock summary.
     */
    public function index(): JsonResponse
    {
        $hospitals = $this->hospitalService->listHospitalsWithStock();

        return response()->json([
            'success' => true,
            'data' => $hospitals,
        ]);
    }

    /**
     * Show details and blood stock levels for a specific hospital.
     */
    public function show(int $id): JsonResponse
    {
        $hospital = $this->hospitalService->getHospitalWithStock($id);

        if (!$hospital) {
            return response()->json([
                'success' => false,
                'message' => 'Hospital not found.',
            ], Response::HTTP_NOT_FOUND);
        }

        return response()->json([
            'success' => true,
            'data' => $hospital,
        ]);
    }
}
