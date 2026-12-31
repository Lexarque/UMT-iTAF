<?php

declare(strict_types=1);

namespace App\Shared\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Blocks inactive or soft-deleted accounts from accessing authenticated API routes (NFR-05, NFR-06).
 */
final class EnsureActiveUser
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && ! (bool) $user->getAttribute('is_active')) {
            return response()->json([
                'message' => 'Account is inactive.',
            ], Response::HTTP_FORBIDDEN);
        }

        return $next($request);
    }
}
