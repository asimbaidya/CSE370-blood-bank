<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterRequest;
use App\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Enterprise User Registration Controller
 * Processes donor/recipient registration, password hashing, and initial auth session.
 */
class RegisterController extends Controller
{
    public function __construct(
        protected AuthService $authService
    ) {}

    /**
     * Handle user registration request.
     */
    public function register(RegisterRequest $request): JsonResponse|RedirectResponse
    {
        $validatedData = $request->validated();
        $user = $this->authService->registerUser($validatedData);

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'success' => true,
                'message' => 'User registered successfully.',
                'data' => [
                    'id' => $user->id,
                    'email' => $user->email,
                    'first_name' => $user->first_name,
                    'last_name' => $user->last_name,
                    'blood_group' => $user->blood_group,
                ],
            ], Response::HTTP_CREATED);
        }

        Auth::guard('web')->login($user);
        if ($request->hasSession()) {
            $request->session()->regenerate();
        }

        return redirect()->intended('/dashboard');
    }
}
