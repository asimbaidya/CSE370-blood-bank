<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Enterprise Session Invalidation & Logout Controller
 * Destroys authentication guards, invalidates session storage, and regenerates CSRF token.
 */
class LogoutController extends Controller
{
    /**
     * Handle user / admin logout request.
     */
    public function logout(Request $request): JsonResponse|RedirectResponse
    {
        if (Auth::guard('web')->check()) {
            Auth::guard('web')->logout();
        }

        if (Auth::guard('admin')->check()) {
            Auth::guard('admin')->logout();
        }

        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'success' => true,
                'message' => 'Successfully logged out.',
            ]);
        }

        return redirect('/login');
    }
}
