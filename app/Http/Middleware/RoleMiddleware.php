<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Enterprise Role-Based Access Control (RBAC) Middleware
 * Enforces role restrictions across administrative and user routes.
 */
class RoleMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param Closure(Request): (Response) $next
     * @param string ...$roles
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $authenticatedUser = null;
        $currentRole = null;

        if (Auth::guard('admin')->check()) {
            $authenticatedUser = Auth::guard('admin')->user();
            $currentRole = $authenticatedUser->role ?? 'admin';
        } elseif (Auth::guard('web')->check()) {
            $authenticatedUser = Auth::guard('web')->user();
            $currentRole = 'user';
        }

        if (!$authenticatedUser || !in_array($currentRole, $roles, true)) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role access.',
                ], Response::HTTP_FORBIDDEN);
            }

            abort(Response::HTTP_FORBIDDEN, 'Unauthorized role access.');
        }

        return $next($request);
    }
}
