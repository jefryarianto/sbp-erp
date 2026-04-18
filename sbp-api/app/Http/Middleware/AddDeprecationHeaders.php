<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class AddDeprecationHeaders
{
    /**
     * Handle an incoming request.
     *
     * Add RFC 8594 deprecation headers to v1 API responses.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Get API version from request attribute (set by ResolveApiVersion middleware)
        $version = $request->attributes->get('api_version', 1);

        // Add deprecation headers only for v1 (deprecated version)
        if ($version === 1) {
            $response->headers->set('Deprecation', 'Sun, 01 Jun 2026 00:00:00 GMT');
            $response->headers->set('Sunset', 'Mon, 01 Dec 2026 00:00:00 GMT');
            $response->headers->set('X-API-Deprecated', 'true');
            $response->headers->set('X-API-Successor', '/api/v2/');
        }

        // Always add version header to indicate which API version handled the request
        $response->headers->set('X-API-Version', 'v' . $version);

        return $response;
    }
}