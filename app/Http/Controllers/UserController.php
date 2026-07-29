<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Enterprise User Management Controller
 * Manages user profiles, donor directory lookup, and user entity operations.
 */
class UserController extends Controller
{
    public function __construct(
        protected UserRepositoryInterface $userRepository
    ) {}

    /**
     * Retrieve authenticated user profile payload.
     */
    public function profile(Request $request): JsonResponse
    {
        $user = Auth::guard('web')->user() ?? Auth::guard('admin')->user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated user.',
            ], 401);
        }

        return response()->json([
            'success' => true,
            'data' => $user,
        ]);
    }

    /**
     * Retrieve list of active blood donors filtered optionally by blood group.
     */
    public function index(Request $request): JsonResponse
    {
        $bloodGroup = $request->query('blood_group');

        if ($bloodGroup) {
            $users = $this->userRepository->getDonorsByBloodGroup((string) $bloodGroup);
        } else {
            $users = \App\Models\User::all();
        }

        return response()->json([
            'success' => true,
            'data' => $users,
        ]);
    }
}
