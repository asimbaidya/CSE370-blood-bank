<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Enterprise Authentication & Session Login Controller
 * Handles user and administrative login workflows with session regeneration and fixation prevention.
 */
class LoginController extends Controller
{
    public function __construct(
        protected AuthService $authService
    ) {}

    /**
     * Authenticate regular user credentials.
     */
    public function login(LoginRequest $request): JsonResponse|RedirectResponse
    {
        $credentials = $request->validated();
        $user = $this->authService->authenticateUser($credentials['email'], $credentials['password']);

        if (!$user) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid credentials.',
                ], Response::HTTP_UNAUTHORIZED);
            }

            return back()->withErrors(['email' => 'Invalid credentials.']);
        }

        Auth::guard('web')->login($user);
        if ($request->hasSession()) {
            $request->session()->regenerate();
        }

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'success' => true,
                'message' => 'Login successful.',
                'data' => [
                    'user' => [
                        'id' => $user->id,
                        'email' => $user->email,
                        'first_name' => $user->first_name,
                        'last_name' => $user->last_name,
                        'blood_group' => $user->blood_group,
                    ],
                ],
            ], Response::HTTP_OK);
        }

        return redirect()->intended('/dashboard');
    }

    /**
     * Authenticate administrative user credentials.
     */
    public function adminLogin(LoginRequest $request): JsonResponse|RedirectResponse
    {
        $credentials = $request->validated();
        $admin = $this->authService->authenticateAdmin($credentials['email'], $credentials['password']);

        if (!$admin) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid admin credentials.',
                ], Response::HTTP_UNAUTHORIZED);
            }

            return back()->withErrors(['email' => 'Invalid admin credentials.']);
        }

        Auth::guard('admin')->login($admin);
        if ($request->hasSession()) {
            $request->session()->regenerate();
        }

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'success' => true,
                'message' => 'Admin login successful.',
                'data' => [
                    'admin' => [
                        'id' => $admin->id,
                        'email' => $admin->email,
                        'first_name' => $admin->first_name,
                        'last_name' => $admin->last_name,
                        'role' => $admin->role,
                    ],
                ],
            ], Response::HTTP_OK);
        }

        return redirect()->intended('/admin/dashboard');
    }
}
