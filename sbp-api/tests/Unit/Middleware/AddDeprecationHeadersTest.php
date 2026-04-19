<?php

namespace Tests\Unit\Middleware;

use App\Http\Middleware\AddDeprecationHeaders;
use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\JsonResponse;

class AddDeprecationHeadersTest extends TestCase
{
    #[Test]
    public function it_adds_deprecation_headers_for_v1_requests(): void
    {
        $middleware = new AddDeprecationHeaders;
        $request = Request::create('/api/v1/materials', 'GET');
        $request->attributes->set('api_version', 1);

        $response = $middleware->handle($request, fn () => new JsonResponse(['ok' => true]));

        $this->assertSame('true', $response->headers->get('X-API-Deprecated'));
        $this->assertSame('/api/v2/', $response->headers->get('X-API-Successor'));
        $this->assertSame('v1', $response->headers->get('X-API-Version'));
        $this->assertNotNull($response->headers->get('Deprecation'));
        $this->assertNotNull($response->headers->get('Sunset'));
    }

    #[Test]
    public function it_adds_only_version_header_for_v2_requests(): void
    {
        $middleware = new AddDeprecationHeaders;
        $request = Request::create('/api/v2/versions', 'GET');
        $request->attributes->set('api_version', 2);

        $response = $middleware->handle($request, fn () => new JsonResponse(['ok' => true]));

        $this->assertSame('v2', $response->headers->get('X-API-Version'));
        $this->assertNull($response->headers->get('Deprecation'));
        $this->assertNull($response->headers->get('Sunset'));
        $this->assertNull($response->headers->get('X-API-Deprecated'));
        $this->assertNull($response->headers->get('X-API-Successor'));
    }
}
