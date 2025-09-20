<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSuperadmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user || $user->level !== 'admin') {
            return response()->json(['message' => 'Access denied: superadmin only'], 403);
        }

        return $next($request);
    }
}
