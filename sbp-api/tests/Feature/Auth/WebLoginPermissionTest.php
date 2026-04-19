<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class WebLoginPermissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_without_explicit_permissions_can_access_dashboard_after_login(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Role::findOrCreate('super_admin', 'web');

        $user = User::factory()->create([
            'email' => 'superadmin-login@example.com',
            'password' => Hash::make('secret123'),
            'is_active' => true,
        ]);
        $user->assignRole('super_admin');

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'secret123',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->followRedirects($response)->assertOk();
    }
}
