<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class VersionController extends Controller
{
    /**
     * Get available API versions.
     */
    public function index(): JsonResponse
    {
        return response()->json([
            'versions' => [
                [
                    'version' => 'v1',
                    'status' => 'deprecated',
                    'deprecated_at' => '2026-06-01',
                    'sunset_at' => '2026-12-01',
                    'docs' => '/api/v1/docs',
                ],
                [
                    'version' => 'v2',
                    'status' => 'active',
                    'released_at' => '2026-04-18',
                    'docs' => '/api/v2/docs',
                ],
            ],
            'current_version' => 'v2',
            'default_version' => 'v2',
        ]);
    }

    /**
     * Get API version changelog.
     */
    public function changelog(): JsonResponse
    {
        return response()->json([
            'changelog' => [
                'v2' => [
                    'released' => '2026-04-18',
                    'status' => 'active',
                    'changes' => [
                        'Enhanced date formatting (ISO 8601)',
                        'Additional computed fields',
                        'Improved response consistency',
                        'Backward-compatible field aliases',
                    ],
                    'breaking_changes' => false,
                ],
                'v1' => [
                    'released' => '2025-01-01',
                    'status' => 'deprecated',
                    'sunset_date' => '2026-12-01',
                    'changes' => ['Initial release'],
                ],
            ],
            'latest_version' => 'v2',
        ]);
    }
}
