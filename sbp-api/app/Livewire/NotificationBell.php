<?php

namespace App\Livewire;

use App\Domain\Master\Models\Notification;
use Livewire\Component;

class NotificationBell extends Component
{
    public int $unreadCount = 0;

    public array $notifications = [];

    public bool $isOpen = false;

    protected $listeners = ['notificationReceived' => 'loadNotifications'];

    public function mount()
    {
        $this->loadNotifications();
    }

    public function loadNotifications()
    {
        if (! auth()->check()) {
            return;
        }

        $userId = (string) auth()->id();

        $this->unreadCount = Notification::query()
            ->where('user_id', $userId)
            ->whereNull('read_at')
            ->count();

        $this->notifications = Notification::query()
            ->where('user_id', $userId)
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get()
            ->map(fn ($n) => [
                'id' => $n->id,
                'title' => $n->title ?: 'Notifikasi',
                'message' => $n->message ?? '',
                'created_at' => $n->created_at->diffForHumans(),
                'is_read' => ! is_null($n->read_at),
                'url' => $n->action_url,
            ])
            ->toArray();
    }

    public function toggleDropdown()
    {
        $this->isOpen = ! $this->isOpen;
    }

    public function markAsRead(string $notificationId)
    {
        if (! auth()->check()) {
            return;
        }

        $notification = Notification::query()
            ->where('id', $notificationId)
            ->where('user_id', auth()->id())
            ->first();

        if ($notification && is_null($notification->read_at)) {
            $notification->markAsRead();
            $this->loadNotifications();
        }
    }

    public function markAllAsRead()
    {
        if (! auth()->check()) {
            return;
        }

        Notification::query()
            ->where('user_id', auth()->id())
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        $this->loadNotifications();
    }

    public function render()
    {
        return view('livewire.notification-bell');
    }
}
