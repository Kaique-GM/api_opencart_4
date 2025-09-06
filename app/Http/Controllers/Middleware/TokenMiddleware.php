<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TokenMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        $token = $request->header('Authorization');
        $expectedToken = 'Bearer ' . env('API_TOKEN');

        if ($token !== $expectedToken) {
            return response()->json(['error' => 'Invalid or missing token.'], 401);
        }

        return $next($request);
    }
}
