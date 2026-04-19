<?php

namespace Tests\Unit\Middleware;

use App\Http\Middleware\ResolveApiVersion;
use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Response;

class ResolveApiVersionTest extends TestCase
{
    #[Test]
    public function it_resolves_version_from_prefixed_api_path(): void
    {
        $middleware = new ResolveApiVersion;
        $request = Request::create('/api/v2/projects', 'GET');

        $middleware->handle($request, function (Request $handledRequest): Response {
            $this->assertSame(2, $handledRequest->attributes->get('api_version'));

            return new Response('', 204);
        });
    }

    #[Test]
    public function it_defaults_to_v1_for_legacy_api_path(): void
    {
        $middleware = new ResolveApiVersion;
        $request = Request::create('/api/materials', 'GET');

        $middleware->handle($request, function (Request $handledRequest): Response {
            $this->assertSame(1, $handledRequest->attributes->get('api_version'));

            return new Response('', 204);
        });
    }
}
