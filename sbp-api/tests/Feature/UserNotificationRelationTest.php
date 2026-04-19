<?php

namespace Tests\Feature;

use App\Domain\Master\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserNotificationRelationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_notifications_relation_uses_user_id_column(): void
    {
        $user = User::factory()->create();

        Notification::query()->create([
            'user_id' => $user->id,
            'type' => 'project_status',
            'title' => 'Notif 1',
            'message' => 'Unread',
        ]);

        Notification::query()->create([
            'user_id' => $user->id,
            'type' => 'approval',
            'title' => 'Notif 2',
            'message' => 'Read',
            'read_at' => now(),
        ]);

        $this->assertCount(2, $user->notifications()->get());
        $this->assertCount(1, $user->unreadNotifications()->get());
        $this->assertCount(1, $user->readNotifications()->get());
    }
}
