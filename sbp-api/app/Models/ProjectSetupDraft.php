<?php

namespace App\Models;

use App\Models\Concerns\UsesUuidPrimaryKey;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectSetupDraft extends Model
{
    use HasFactory, UsesUuidPrimaryKey;

    protected $fillable = [
        'user_id',
        'current_step',
        'data',
        'last_saved_at',
    ];

    protected $casts = [
        'data' => 'array',
        'last_saved_at' => 'datetime',
        'current_step' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isOwner(int $userId): bool
    {
        return $this->user_id === $userId;
    }

    public function scopeForUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }
}
