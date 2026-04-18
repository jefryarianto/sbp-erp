<?php

namespace App\Domain\Master\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Builder;

/**
 * Webhook delivery log model for tracking webhook deliveries
 *
 * @property string $id
 * @property string $webhook_id
 * @property string $event_type
 * @property array $payload
 * @property int|null $response_status
 * @property string|null $response_body
 * @property int $attempt_number
 * @property string $status
 * @property string|null $error_message
 * @property int|null $http_code
 * @property \Carbon\Carbon|null $delivered_at
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 *
 * @method static Builder successful()
 * @method static Builder failed()
 * @method static Builder pending()
 */
#[Fillable(['webhook_id', 'event_type', 'payload', 'response_status', 'response_body', 'attempt_number', 'status', 'error_message', 'http_code', 'delivered_at'])]
class WebhookDeliveryLog extends BaseModel
{
    protected $table = 'webhook_delivery_logs';

    /**
     * The attributes that should be cast.
     *
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'delivered_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * Get the webhook this delivery log belongs to
     */
    public function webhook(): BelongsTo
    {
        return $this->belongsTo(Webhook::class, 'webhook_id');
    }

    /**
     * Scope to get only successful deliveries
     */
    public function scopeSuccessful(Builder $query): Builder
    {
        return $query->where('status', 'success');
    }

    /**
     * Scope to get only failed deliveries
     */
    public function scopeFailed(Builder $query): Builder
    {
        return $query->where('status', 'failed');
    }

    /**
     * Scope to get only pending deliveries
     */
    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', 'pending');
    }
}