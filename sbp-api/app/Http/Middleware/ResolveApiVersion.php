<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveApiVersion
{
    /**
     * Handle an incoming request.
     *
     * Extract API version from URL path (e.g., /api/v1/ or /api/v2/)
     * and set it as a request attribute for downstream use.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $path = $request->path();

        // Extract version from URL path: api/v1 or api/v2
        if (preg_match('#^api/v(\d+)#', $path, $matches)) {
            $version = (int) $matches[1];
        } else {
            // Default to v1 for backward compatibility if no version in path
            $version = 1;
        }

        // Set the API version as a request attribute
        $request->attributes->set('api_version', $version);

        return $next($request);
    }
}
