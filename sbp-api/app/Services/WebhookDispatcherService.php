<?php

namespace App\Services;

use App\Domain\Master\Models\Webhook;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class WebhookDispatcherService implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Event name to webhook event mapping
     */
    protected static array $eventMapping = [
        \App\Events\ProjectCreated::class => 'project.created',
        \App\Events\ProjectUpdated::class => 'project.updated',
        \App\Events\ProjectDeleted::class => 'project.deleted',
        \App\Events\DailyReportCreated::class => 'daily_report.created',
        \App\Events\DailyReportUpdated::class => 'daily_report.updated',
        \App\Events\DailyReportDeleted::class => 'daily_report.deleted',
        \App\Events\JournalEntryCreated::class => 'journal_entry.created',
        \App\Events\JournalEntryUpdated::class => 'journal_entry.updated',
        \App\Events\JournalEntryDeleted::class => 'journal_entry.deleted',
    ];

    /**
     * Dispatch an event to subscribed webhooks
     */
    public function dispatchEvent(object $event): void
    {
        $eventType = $this->getEventType($event);
        
        if (!$this->isEventTypeSubscribed($eventType)) {
            return;
        }

        $webhooks = Webhook::where('is_active', true)
            ->whereJsonContains('events', $eventType)
            ->get();

        $payload = $this->getWebhookPayload($event, $eventType);

        foreach ($webhooks as $webhook) {
            \App\Jobs\DeliverWebhookJob::dispatch($webhook, $eventType, $payload);
        }
    }

    /**
     * Get the webhook event name for a given event class
     */
    public function getEventType(object $event): ?string
    {
        return self::$eventMapping[get_class($event)] ?? null;
    }

    /**
     * Get mapping of event classes to webhook event names
     */
    public function getSubscribedEvents(): array
    {
        return self::$eventMapping;
    }

    /**
     * Check if any webhooks are subscribed to this event type
     */
    public function isEventTypeSubscribed(string $eventType): bool
    {
        return Webhook::where('is_active', true)
            ->whereJsonContains('events', $eventType)
            ->exists();
    }

    /**
     * Build standardized webhook payload
     */
    public function getWebhookPayload(object $event, string $eventType): array
    {
        $payload = [
            'event' => $eventType,
            'timestamp' => $event->timestamp ?? now()->toIso8601String(),
            'data' => [],
        ];

        // Extract data based on event type
        match (true) {
            $event instanceof \App\Events\ProjectCreated || 
            $event instanceof \App\Events\ProjectUpdated => $payload['data'] = [
                'id' => $event->project->id,
                'name' => $event->project->name,
                'code' => $event->project->code,
                'status' => $event->project->status,
            ],
            $event instanceof \App\Events\ProjectDeleted => $payload['data'] = [
                'id' => $event->projectId,
            ],
            $event instanceof \App\Events\DailyReportCreated ||
            $event instanceof \App\Events\DailyReportUpdated => $payload['data'] = [
                'id' => $event->dailyReport->id,
                'project_id' => $event->dailyReport->project_id,
                'report_date' => $event->dailyReport->report_date?->toIso8601String(),
                'status' => $event->dailyReport->status,
            ],
            $event instanceof \App\Events\DailyReportDeleted => $payload['data'] = [
                'id' => $event->dailyReportId,
                'project_id' => $event->projectId,
            ],
            $event instanceof \App\Events\JournalEntryCreated ||
            $event instanceof \App\Events\JournalEntryUpdated => $payload['data'] = [
                'id' => $event->journalEntry->id,
                'journal_code' => $event->journalEntry->journal_code,
                'journal_date' => $event->journalEntry->journal_date?->toIso8601String(),
                'posted' => $event->journalEntry->posted,
            ],
            $event instanceof \App\Events\JournalEntryDeleted => $payload['data'] = [
                'id' => $event->journalEntryId,
                'project_id' => $event->projectId,
            ],
            default => null,
        };

        // Add original attributes for update events
        if (property_exists($event, 'originalAttributes') && $event->originalAttributes) {
            $payload['original_attributes'] = $event->originalAttributes;
        }

        return $payload;
    }
}