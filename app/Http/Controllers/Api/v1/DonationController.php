<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Http\Requests\DonationRequest;
use App\Services\DonationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Enterprise API v1 Donation Controller
 * Handles logging blood bag donations and calculating inventory summaries.
 */
class DonationController extends Controller
{
    public function __construct(
        protected DonationService $donationService
    ) {}

    /**
     * Log a new donor blood bag donation.
     */
    public function store(DonationRequest $request): JsonResponse
    {
        $user = $request->user();

        try {
            $donation = $this->donationService->logDonation($user, $request->validated());

            return response()->json([
                'success' => true,
                'message' => 'Donation logged successfully.',
                'data' => $donation,
            ], Response::HTTP_CREATED);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    /**
     * Retrieve global available blood inventory summary.
     */
    public function inventory(): JsonResponse
    {
        $summary = $this->donationService->calculateInventory();

        return response()->json([
            'success' => true,
            'data' => $summary,
        ]);
    }
}
