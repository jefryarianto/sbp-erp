<?php

namespace Database\Seeders;

use App\Domain\Master\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserRoleSeeder extends Seeder
{
    public function run(): void
    {
        $adminRole = Role::where('name', 'admin')->first();
        $managerRole = Role::where('name', 'manager')->first();
        $pmRole = Role::where('name', 'pm')->first();
        $siteManagerRole = Role::where('name', 'site-manager')->first();
        $mandorRole = Role::where('name', 'mandor')->first();
        $operatorRole = Role::where('name', 'operator')->first();
        $adminQuarryRole = Role::where('name', 'admin-quarry')->first();
        $adminKeuanganRole = Role::where('name', 'admin-keuangan')->first();

        $admin = User::firstOrCreate(
            ['email' => 'admin@sbp-erp.com'],
            [
                'name' => 'Administrator',
                'password' => 'password',
            ]
        );
        if ($adminRole) {
            $admin->roles()->sync([$adminRole->id]);
        }

        $manager = User::firstOrCreate(
            ['email' => 'manager@sbp-erp.com'],
            [
                'name' => 'Manager Portfolio',
                'password' => 'password',
            ]
        );
        if ($managerRole) {
            $manager->roles()->sync([$managerRole->id]);
        }

        $pm = User::firstOrCreate(
            ['email' => 'pm@sbp-erp.com'],
            [
                'name' => 'Project Manager',
                'password' => 'password',
            ]
        );
        if ($pmRole) {
            $pm->roles()->sync([$pmRole->id]);
        }

        $siteManager = User::firstOrCreate(
            ['email' => 'site-manager@sbp-erp.com'],
            [
                'name' => 'Site Manager',
                'password' => 'password',
            ]
        );
        if ($siteManagerRole) {
            $siteManager->roles()->sync([$siteManagerRole->id]);
        }

        $mandor = User::firstOrCreate(
            ['email' => 'mandor@sbp-erp.com'],
            [
                'name' => 'Mandor Lapangan',
                'password' => 'password',
            ]
        );
        if ($mandorRole) {
            $mandor->roles()->sync([$mandorRole->id]);
        }

        $operator = User::firstOrCreate(
            ['email' => 'operator@sbp-erp.com'],
            [
                'name' => 'Operator',
                'password' => 'password',
            ]
        );
        if ($operatorRole) {
            $operator->roles()->sync([$operatorRole->id]);
        }

        $adminQuarry = User::firstOrCreate(
            ['email' => 'admin-quarry@sbp-erp.com'],
            [
                'name' => 'Admin Quarry',
                'password' => 'password',
            ]
        );
        if ($adminQuarryRole) {
            $adminQuarry->roles()->sync([$adminQuarryRole->id]);
        }

        $adminKeuangan = User::firstOrCreate(
            ['email' => 'admin-keuangan@sbp-erp.com'],
            [
                'name' => 'Admin Keuangan',
                'password' => 'password',
            ]
        );
        if ($adminKeuanganRole) {
            $adminKeuangan->roles()->sync([$adminKeuanganRole->id]);
        }
    }
}
