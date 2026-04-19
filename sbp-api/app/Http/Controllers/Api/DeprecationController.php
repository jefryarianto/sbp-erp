<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class DeprecationController extends Controller
{
    /**
     * Get list of deprecated v1 API endpoints.
     *
     * Returns deprecation information and migration paths.
     */
    public function index(): JsonResponse
    {
        return response()->json([
            'deprecated_at' => '2026-06-01',
            'sunset_at' => '2026-12-01',
            'message' => 'v1 API will be sunset on December 1, 2026. Please migrate to v2.',
            'endpoints' => [
                [
                    'path' => '/api/v1/projects',
                    'method' => 'GET',
                    'replacement' => '/api/v2/projects',
                    'notes' => 'v2 returns enhanced response format with ISO 8601 dates',
                ],
                [
                    'path' => '/api/v1/materials',
                    'method' => 'GET',
                    'replacement' => '/api/v2/materials',
                    'notes' => 'v2 includes additional computed fields',
                ],
                [
                    'path' => '/api/v1/equipment',
                    'method' => 'GET',
                    'replacement' => '/api/v2/equipment',
                    'notes' => 'v2 includes category details',
                ],
                [
                    'path' => '/api/v1/daily-reports',
                    'method' => 'GET',
                    'replacement' => '/api/v2/daily-reports',
                    'notes' => 'v2 includes approval status in response',
                ],
            ],
            'migration_guide' => [
                'steps' => [
                    '1. Update your API client to use /api/v2/ prefix',
                    '2. Test all endpoints with v2 responses',
                    '3. Update any code that parses v1-specific fields',
                    '4. Remove v1 endpoints after migration',
                ],
                'support' => 'Contact the development team for assistance',
            ],
        ]);
    }
}
