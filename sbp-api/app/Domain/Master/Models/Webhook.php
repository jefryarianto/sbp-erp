<?php

namespace App\Domain\Master\Models;

use App\Models\BaseModel;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Webhook configuration model for external event delivery
 *
 * @property string $id
 * @property string $url
 * @property string $secret
 * @property array $events
 * @property bool $is_active
 * @property string|null $name
 * @property string|null $description
 * @property string $created_by
 * @property Carbon $created_at
 * @property Carbon $updated_at
 *
 * @method static Builder active()
 */
#[Fillable(['url', 'secret', 'events', 'is_active', 'name', 'description', 'created_by'])]
class Webhook extends BaseModel
{
    protected $table = 'webhooks';

    /**
     * The attributes that should be cast.
     *
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'events' => 'array',
            'is_active' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * Get the user who created this webhook
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Scope to get only active webhooks
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Get the event types this webhook subscribes to
     *
     * @return array<int, string>
     */
    public function getEventTypes(): array
    {
        return $this->events ?? [];
    }

    /**
     * Check if this webhook subscribes to a specific event type
     */
    public function subscribesToEvent(string $eventType): bool
    {
        return in_array($eventType, $this->getEventTypes());
    }

    /**
     * Generate HMAC-SHA256 signature for the payload
     */
    public function generateSignature(array $payload): string
    {
        return hash_hmac('sha256', json_encode($payload), $this->secret);
    }

    /**
     * Get the allowed event types for validation
     */
    public static function getAllowedEventTypes(): array
    {
        return [
            'project.created',
            'project.updated',
            'project.deleted',
            'daily_report.created',
            'daily_report.updated',
            'daily_report.deleted',
            'journal_entry.created',
            'journal_entry.updated',
            'journal_entry.deleted',
        ];
    }
}
