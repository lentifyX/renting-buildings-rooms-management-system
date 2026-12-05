<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthenticated.',
                    'data' => null,
                ], 401);
            }

            return redirect()->route('login');
        }

        if (! $user->hasRole('admin')) {
            if ($request->expectsJson()) {
                abort(403, 'Forbidden');
            }
            abort(403);
        }

        return $next($request);
    }
}
