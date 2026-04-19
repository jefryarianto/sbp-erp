<?php

namespace App\Http\Controllers\Api;

use App\Domain\Master\Models\Webhook;
use App\Domain\Master\Models\WebhookDeliveryLog;
use App\Http\Controllers\Controller;
use App\Jobs\DeliverWebhookJob;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * API Controller for webhook delivery log management
 */
class WebhookDeliveryController extends Controller
{
    /**
     * List delivery logs for a webhook.
     */
    public function index(Request $request, Webhook $webhook): JsonResource
    {
        $query = WebhookDeliveryLog::where('webhook_id', $webhook->id)
            ->orderBy('created_at', 'desc');

        if ($request->has('status')) {
            $query->where('status', $request->input('status'));
        }

        $logs = $query->paginate($request->integer('per_page', 15));

        return JsonResource::collection($logs);
    }

    /**
     * Get a single delivery log.
     */
    public function show(WebhookDeliveryLog $deliveryLog): JsonResponse
    {
        return response()->json([
            'id' => $deliveryLog->id,
            'webhook_id' => $deliveryLog->webhook_id,
            'event_type' => $deliveryLog->event_type,
            'payload' => $deliveryLog->payload,
            'response_status' => $deliveryLog->response_status,
            'response_body' => $deliveryLog->response_body,
            'attempt_number' => $deliveryLog->attempt_number,
            'status' => $deliveryLog->status,
            'error_message' => $deliveryLog->error_message,
            'http_code' => $deliveryLog->http_code,
            'delivered_at' => $deliveryLog->delivered_at,
            'created_at' => $deliveryLog->created_at,
            'updated_at' => $deliveryLog->updated_at,
        ]);
    }

    /**
     * Retry a failed delivery.
     */
    public function retry(WebhookDeliveryLog $deliveryLog): JsonResponse
    {
        $webhook = $deliveryLog->webhook;

        if (! $webhook) {
            return response()->json(['message' => 'Webhook not found'], 404);
        }

        if (! $webhook->is_active) {
            return response()->json(['message' => 'Webhook is inactive'], 400);
        }

        // Dispatch new delivery job
        DeliverWebhookJob::dispatch($webhook, $deliveryLog->event_type, $deliveryLog->payload);

        return response()->json(['message' => 'Delivery retry dispatched']);
    }
}
