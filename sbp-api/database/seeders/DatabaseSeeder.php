<?php

namespace Database\Seeders;

use App\Domain\Master\Models\Project;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Run permission seeder first
        $this->call([
            PermissionSeeder::class,
        ]);

        // Create demo users with roles
        $this->createDemoUsers();

        // Create sample projects
        $this->createSampleProjects();
    }

    protected function createDemoUsers(): void
    {
        // Create Super Admin
        $superAdmin = User::factory()->create([
            'name' => 'Super Admin',
            'email' => 'superadmin@example.com',
            'password' => Hash::make('password'),
        ]);
        $superAdmin->assignRole('super_admin');

        // Create Admin
        $admin = User::factory()->create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => Hash::make('password'),
        ]);
        $admin->assignRole('admin');

        // Create Project Manager
        $pm = User::factory()->create([
            'name' => 'Project Manager',
            'email' => 'pm@example.com',
            'password' => Hash::make('password'),
        ]);
        $pm->assignRole('project_manager');

        // Create Project Member
        $member = User::factory()->create([
            'name' => 'Project Member',
            'email' => 'member@example.com',
            'password' => Hash::make('password'),
        ]);
        $member->assignRole('project_member');

        // Create Viewer
        $viewer = User::factory()->create([
            'name' => 'Viewer User',
            'email' => 'viewer@example.com',
            'password' => Hash::make('password'),
        ]);
        $viewer->assignRole('viewer');

        $this->command->info('Demo users created:');
        $this->command->info('- superadmin@example.com / password (Super Admin)');
        $this->command->info('- admin@example.com / password (Admin)');
        $this->command->info('- pm@example.com / password (Project Manager)');
        $this->command->info('- member@example.com / password (Project Member)');
        $this->command->info('- viewer@example.com / password (Viewer)');
    }

    protected function createSampleProjects(): void
    {
        // Create sample projects
        $project1 = Project::factory()->create([
            'name' => 'Proyek Jalan Tol Jakarta-Bandung',
            'code' => 'JTJB-001',
        ]);

        $project2 = Project::factory()->create([
            'name' => 'Proyek Gedung Perkantoran Surabaya',
            'code' => 'GPS-001',
        ]);

        $this->command->info('Sample projects created');
    }
}