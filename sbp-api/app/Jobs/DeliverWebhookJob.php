<?php

namespace App\Jobs;

use App\Domain\Master\Models\Webhook;
use App\Domain\Master\Models\WebhookDeliveryLog;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Job to deliver webhook payloads to subscribed endpoints
 * Implements retry logic with exponential backoff
 */
class DeliverWebhookJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Maximum number of retry attempts
     */
    public int $tries = 3;

    /**
     * Backoff strategy: 10s, 60s, 300s (exponential)
     */
    public array $backoff = [10, 60, 300];

    /**
     * Timeout for each attempt
     */
    public int $timeout = 30;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public Webhook $webhook,
        public string $eventType,
        public array $payload
    ) {
        $this->onQueue('webhooks');
    }

    /**
     * Get the unique ID for the job (prevent duplicates)
     */
    public function uniqueId(): string
    {
        return $this->webhook->id . '-' . $this->eventType . '-' . md5(json_encode($this->payload));
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        // Create delivery log entry
        $deliveryLog = $this->createDeliveryLog();

        try {
            // Generate HMAC-SHA256 signature
            $signature = $this->webhook->generateSignature($this->payload);
            $timestamp = now()->toIso8601String();

            // Make HTTP request
            $response = Http::timeout($this->timeout)
                ->withHeaders([
                    'Content-Type' => 'application/json',
                    'X-Webhook-Signature' => $signature,
                    'X-Webhook-Event' => $this->eventType,
                    'X-Webhook-Timestamp' => $timestamp,
                ])
                ->post($this->webhook->url, $this->payload);

            // Update delivery log with response
            $this->updateDeliveryLog($deliveryLog, $response);

            if ($response->successful()) {
                Log::info("Webhook delivered successfully", [
                    'webhook_id' => $this->webhook->id,
                    'event_type' => $this->eventType,
                    'status' => $response->status(),
                ]);
            } else {
                Log::warning("Webhook delivery failed", [
                    'webhook_id' => $this->webhook->id,
                    'event_type' => $this->eventType,
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                // Throw to trigger retry
                throw new \RuntimeException("Webhook delivery failed with status: {$response->status()}");
            }
        } catch (\Throwable $e) {
            $this->handleFailure($deliveryLog, $e);
            throw $e;
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed(?\Throwable $exception): void
    {
        Log::error("Webhook delivery job failed permanently", [
            'webhook_id' => $this->webhook->id,
            'event_type' => $this->eventType,
            'exception' => $exception?->getMessage(),
        ]);
    }

    /**
     * Create the initial delivery log entry
     */
    protected function createDeliveryLog(): WebhookDeliveryLog
    {
        return WebhookDeliveryLog::create([
            'webhook_id' => $this->webhook->id,
            'event_type' => $this->eventType,
            'payload' => $this->payload,
            'attempt_number' => $this->attempts(),
            'status' => 'pending',
        ]);
    }

    /**
     * Update delivery log with response
     */
    protected function updateDeliveryLog(WebhookDeliveryLog $log, $response): void
    {
        $isSuccess = $response->successful();

        $log->update([
            'response_status' => $response->status(),
            'response_body' => mb_substr($response->body(), 0, 65535),
            'http_code' => $response->status(),
            'status' => $isSuccess ? 'success' : 'failed',
            'delivered_at' => $isSuccess ? now() : null,
        ]);
    }

    /**
     * Handle delivery failure
     */
    protected function handleFailure(WebhookDeliveryLog $log, \Throwable $exception): void
    {
        $log->update([
            'status' => 'failed',
            'error_message' => mb_substr($exception->getMessage(), 0, 65535),
        ]);
    }
}