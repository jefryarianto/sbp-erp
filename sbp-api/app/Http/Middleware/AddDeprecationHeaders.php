<?php

namespace App\Http\Middleware;

use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AddDeprecationHeaders
{
    private const DEPRECATION_AT = '2026-06-01 00:00:00 UTC';

    private const SUNSET_AT = '2026-12-01 00:00:00 UTC';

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
            $response->headers->set('Deprecation', CarbonImmutable::parse(self::DEPRECATION_AT)->toRfc7231String());
            $response->headers->set('Sunset', CarbonImmutable::parse(self::SUNSET_AT)->toRfc7231String());
            $response->headers->set('X-API-Deprecated', 'true');
            $response->headers->set('X-API-Successor', '/api/v2/');
        }

        // Always add version header to indicate which API version handled the request
        $response->headers->set('X-API-Version', 'v'.$version);

        return $response;
    }
}
