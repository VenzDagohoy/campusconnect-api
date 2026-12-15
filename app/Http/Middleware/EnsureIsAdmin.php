<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureIsAdmin
{
    public function handle(Request $request, Closure $next): Response 
    {
        $user = $request->user();
        
        // user() returns null if not authenticated
        // isAdmin() checks if the role is "admin"
        if (!$user || !$user->isAdmin()) {
            return response()->json([
                "success" => false,
                "message" => "Administrator access required. You do not have permission to perform this action.",
            ], 403);
        }
        
        return $next($request); // User is an admin, continue
    }
}