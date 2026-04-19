<?php

namespace Database\Seeders;

use App\Domain\Master\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            ['name' => 'admin'],
            ['name' => 'project_manager'],
            ['name' => 'manager'],
            ['name' => 'pm'],
            ['name' => 'site-manager'],
            ['name' => 'mandor'],
            ['name' => 'operator'],
            ['name' => 'admin-quarry'],
            ['name' => 'admin-keuangan'],
            ['name' => 'viewer'],
        ];

        foreach ($roles as $role) {
            Role::updateOrCreate(
                ['name' => $role['name']],
                $role
            );
        }
    }
}
