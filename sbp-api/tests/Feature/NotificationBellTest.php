<?php

namespace Tests\Feature;

use App\Domain\Master\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class NotificationBellTest extends TestCase
{
    use RefreshDatabase;

    public function test_notification_bell_loads_unread_count_from_notifications_table(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        Notification::query()->create([
            'user_id' => $user->id,
            'type' => 'project_status',
            'title' => 'Proyek update',
            'message' => 'Ada pembaruan proyek.',
            'action_url' => '/admin/projects',
            'metadata' => ['source' => 'test'],
        ]);

        Notification::query()->create([
            'user_id' => $user->id,
            'type' => 'approval',
            'title' => 'Approval selesai',
            'message' => 'Laporan harian disetujui.',
            'read_at' => now(),
        ]);

        $component = Livewire::test('notification-bell');

        $this->assertSame(1, $component->get('unreadCount'));
        $this->assertCount(2, $component->get('notifications'));
    }

    public function test_notification_bell_can_mark_notification_as_read(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $notification = Notification::query()->create([
            'user_id' => $user->id,
            'type' => 'project_status',
            'title' => 'Perubahan status proyek',
            'message' => 'Silakan cek dashboard proyek.',
        ]);

        Livewire::test('notification-bell')
            ->call('markAsRead', $notification->id);

        $this->assertDatabaseHas('notifications', [
            'id' => $notification->id,
            'user_id' => $user->id,
        ]);
        $this->assertNotNull($notification->fresh()->read_at);
    }
}
