<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Http\Requests\CreateSearchRequest;
use App\Http\Requests\ResolveSearchRequest;
use App\Services\SearchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Enterprise API v1 Search Request Controller
 * Manages posting, filtering, and resolving blood donation search requests.
 */
class SearchController extends Controller
{
    public function __construct(
        protected SearchService $searchService
    ) {}

    /**
     * List and filter blood search requests.
     */
    public function index(Request $request): JsonResponse
    {
        $bloodGroup = $request->query('blood_group');
        if ($bloodGroup !== null) {
            $bloodGroup = str_replace(' ', '+', $bloodGroup);
            $bloodGroup = trim($bloodGroup);
        }

        $searchStatus = null;
        if ($request->has('search_status')) {
            $searchStatus = filter_var($request->query('search_status'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        }

        $searches = $this->searchService->listRequests($bloodGroup, $searchStatus);

        return response()->json([
            'success' => true,
            'data' => $searches,
        ]);
    }

    /**
     * Create a new blood search request.
     */
    public function store(CreateSearchRequest $request): JsonResponse
    {
        $user = $request->user();

        $search = $this->searchService->createRequest($user, $request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Search request created successfully.',
            'data' => $search,
        ], Response::HTTP_CREATED);
    }

    /**
     * Resolve an existing blood search request.
     */
    public function resolve(ResolveSearchRequest $request, int $id): JsonResponse
    {
        $user = $request->user();

        try {
            $search = $this->searchService->resolveRequest($user, $id);

            return response()->json([
                'success' => true,
                'message' => 'Search request resolved successfully.',
                'data' => $search,
            ], Response::HTTP_OK);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }
}
