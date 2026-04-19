<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        // Create Super Admin role if not exists
        $superAdminRole = Role::firstOrCreate([
            'name' => 'super_admin',
            'guard_name' => 'web',
        ]);

        // Create Admin user
        $user = User::updateOrCreate(
            ['email' => 'admin@sbp-erp.com'],
            [
                'name' => 'Administrator',
                'password' => bcrypt('password'),
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        // Assign role
        if (! $user->hasRole($superAdminRole)) {
            $user->assignRole($superAdminRole);
        }

        $this->command->info('✅ Admin user created successfully:');
        $this->command->info('📧 Email: admin@sbp-erp.com');
        $this->command->info('🔑 Password: password');
    }
}
