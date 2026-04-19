<?php

namespace App\Http\Controllers\Api;

use App\Domain\Master\Models\Webhook;
use App\Http\Controllers\Controller;
use App\Jobs\DeliverWebhookJob;
use Illuminate\Http\JsonResponse;

/**
 * API Controller for webhook testing/ping
 */
class WebhookTestController extends Controller
{
    /**
     * Send a test webhook to verify configuration.
     */
    public function ping(Webhook $webhook): JsonResponse
    {
        if (! $webhook->is_active) {
            return response()->json([
                'message' => 'Webhook is inactive. Please activate it first.',
            ], 400);
        }

        $testPayload = [
            'event' => 'webhook.test',
            'timestamp' => now()->toIso8601String(),
            'data' => [
                'message' => 'Test webhook from SBP ERP',
                'webhook_name' => $webhook->name,
                'webhook_id' => $webhook->id,
            ],
        ];

        // Dispatch test delivery job
        DeliverWebhookJob::dispatch($webhook, 'webhook.test', $testPayload);

        return response()->json([
            'message' => 'Test webhook dispatched successfully',
            'webhook_id' => $webhook->id,
            'event_type' => 'webhook.test',
        ]);
    }
}
