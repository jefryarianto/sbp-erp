<?php

namespace App\Domain\Master\Services;

use App\Domain\Master\Models\Notification;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Ramsey\Uuid\Uuid;

class NotificationService
{
    /**
     * Create a new notification
     */
    public function create(array $data): Notification
    {
        $notification = new Notification();
        $notification->id = Uuid::uuid4()->toString();
        $notification->user_id = $data['user_id'];
        $notification->type = $data['type'];
        $notification->title = $data['title'];
        $notification->message = $data['message'] ?? null;
        $notification->action_url = $data['action_url'] ?? null;
        $notification->metadata = $data['metadata'] ?? null;
        $notification->save();

        return $notification;
    }

    /**
     * Get notifications for a user
     */
    public function getForUser(string $userId, int $perPage = 15): LengthAwarePaginator
    {
        return Notification::where('user_id', $userId)
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);
    }

    /**
     * Get unread notifications for a user
     */
    public function getUnreadForUser(string $userId): Collection
    {
        return Notification::where('user_id', $userId)
            ->whereNull('read_at')
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Get unread notification count for a user
     */
    public function getUnreadCount(string $userId): int
    {
        return Notification::where('user_id', $userId)
            ->whereNull('read_at')
            ->count();
    }

    /**
     * Mark a notification as read
     */
    public function markAsRead(string $notificationId): bool
    {
        $notification = Notification::find($notificationId);
        
        if (!$notification) {
            return false;
        }

        if ($notification->read_at === null) {
            $notification->update(['read_at' => now()]);
        }

        return true;
    }

    /**
     * Mark all notifications as read for a user
     */
    public function markAllAsRead(string $userId): int
    {
        return Notification::where('user_id', $userId)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
    }

    /**
     * Delete a notification
     */
    public function delete(string $notificationId): bool
    {
        $notification = Notification::find($notificationId);
        
        if (!$notification) {
            return false;
        }

        return (bool) $notification->delete();
    }

    /**
     * Delete all read notifications for a user
     */
    public function deleteReadNotifications(string $userId): int
    {
        return Notification::where('user_id', $userId)
            ->whereNotNull('read_at')
            ->delete();
    }
}