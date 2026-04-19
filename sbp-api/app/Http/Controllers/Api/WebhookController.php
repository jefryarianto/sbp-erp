<?php

namespace App\Http\Controllers\Api;

use App\Domain\Master\Models\Webhook;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreWebhookRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * API Controller for Webhook configuration management
 */
class WebhookController extends Controller
{
    /**
     * List all webhooks.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Webhook::query()
            ->when($request->has('is_active'), fn ($q) => $q->where('is_active', $request->boolean('is_active')))
            ->orderBy('created_at', 'desc');

        $webhooks = $query->paginate($request->integer('per_page', 15));

        // Exclude secret from response for security
        $webhooks->getCollection()->transform(fn ($webhook) => [
            'id' => $webhook->id,
            'url' => $webhook->url,
            'events' => $webhook->events,
            'is_active' => $webhook->is_active,
            'name' => $webhook->name,
            'description' => $webhook->description,
            'created_by' => $webhook->created_by,
            'created_at' => $webhook->created_at,
            'updated_at' => $webhook->updated_at,
        ]);

        return response()->json($webhooks);
    }

    /**
     * Create a new webhook.
     */
    public function store(StoreWebhookRequest $request): JsonResponse
    {
        $webhook = Webhook::create([
            ...$request->validated(),
            'created_by' => $request->user()->id,
        ]);

        return response()->json([
            'message' => 'Webhook created successfully',
            'webhook' => [
                'id' => $webhook->id,
                'url' => $webhook->url,
                'events' => $webhook->events,
                'is_active' => $webhook->is_active,
                'name' => $webhook->name,
                'description' => $webhook->description,
                'created_at' => $webhook->created_at,
                'updated_at' => $webhook->updated_at,
            ],
        ], 201);
    }

    /**
     * Get a single webhook.
     */
    public function show(Webhook $webhook): JsonResponse
    {
        return response()->json([
            'id' => $webhook->id,
            'url' => $webhook->url,
            'events' => $webhook->events,
            'is_active' => $webhook->is_active,
            'name' => $webhook->name,
            'description' => $webhook->description,
            'created_by' => $webhook->created_by,
            'created_at' => $webhook->created_at,
            'updated_at' => $webhook->updated_at,
        ]);
    }

    /**
     * Update a webhook.
     */
    public function update(StoreWebhookRequest $request, Webhook $webhook): JsonResponse
    {
        $webhook->update($request->validated());

        return response()->json([
            'message' => 'Webhook updated successfully',
            'webhook' => [
                'id' => $webhook->id,
                'url' => $webhook->url,
                'events' => $webhook->events,
                'is_active' => $webhook->is_active,
                'name' => $webhook->name,
                'description' => $webhook->description,
                'created_at' => $webhook->created_at,
                'updated_at' => $webhook->updated_at,
            ],
        ]);
    }

    /**
     * Delete a webhook.
     */
    public function destroy(Webhook $webhook): JsonResponse
    {
        $webhook->delete();

        return response()->json(['message' => 'Webhook deleted successfully']);
    }

    /**
     * Toggle webhook active status.
     */
    public function toggle(Webhook $webhook): JsonResponse
    {
        $webhook->update(['is_active' => ! $webhook->is_active]);

        return response()->json([
            'message' => 'Webhook status toggled successfully',
            'is_active' => $webhook->is_active,
        ]);
    }
}
