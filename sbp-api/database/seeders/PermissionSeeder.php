<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class PermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Clear existing data
        Schema::disableForeignKeyConstraints();
        DB::table(config('permission.table_names.role_has_permissions'))->delete();
        DB::table(config('permission.table_names.model_has_permissions'))->delete();
        DB::table(config('permission.table_names.model_has_roles'))->delete();
        Permission::truncate();
        Role::truncate();
        Schema::enableForeignKeyConstraints();

        // Define permissions
        $permissions = [
            // Dashboard & Portfolio
            ['name' => 'dashboard.view', 'guard_name' => 'web'],
            ['name' => 'portfolio.view', 'guard_name' => 'web'],

            // Projects
            ['name' => 'projects.view', 'guard_name' => 'web'],
            ['name' => 'projects.create', 'guard_name' => 'web'],
            ['name' => 'projects.update', 'guard_name' => 'web'],
            ['name' => 'projects.delete', 'guard_name' => 'web'],

            // Reports
            ['name' => 'reports.view', 'guard_name' => 'web'],
            ['name' => 'reports.export', 'guard_name' => 'web'],

            // Project-level operations
            ['name' => 'project_progress.update', 'guard_name' => 'web'],
            ['name' => 'project_cost.update', 'guard_name' => 'web'],
            ['name' => 'project_reports.manage', 'guard_name' => 'web'],

            // Admin functions
            ['name' => 'users.manage', 'guard_name' => 'web'],
            ['name' => 'roles.manage', 'guard_name' => 'web'],
            ['name' => 'settings.manage', 'guard_name' => 'web'],

            // Approvals
            ['name' => 'approvals.view', 'guard_name' => 'web'],
            ['name' => 'approvals.approve', 'guard_name' => 'web'],
            ['name' => 'approvals.reject', 'guard_name' => 'web'],

            // Procurement requisitions
            ['name' => 'procurement.requisitions.view', 'guard_name' => 'web'],
            ['name' => 'procurement.requisitions.create', 'guard_name' => 'web'],
            ['name' => 'procurement.requisitions.submit', 'guard_name' => 'web'],
            ['name' => 'procurement.requisitions.approve', 'guard_name' => 'web'],
            ['name' => 'procurement.requisitions.reject', 'guard_name' => 'web'],
            ['name' => 'procurement.orders.view', 'guard_name' => 'web'],
            ['name' => 'procurement.orders.create', 'guard_name' => 'web'],
            ['name' => 'procurement.orders.issue', 'guard_name' => 'web'],
            ['name' => 'procurement.orders.cancel', 'guard_name' => 'web'],

            // Procurement receipts
            ['name' => 'procurement.receipts.view', 'guard_name' => 'web'],
            ['name' => 'procurement.receipts.create', 'guard_name' => 'web'],
            ['name' => 'procurement.receipts.receive', 'guard_name' => 'web'],
            ['name' => 'procurement.receipts.cancel', 'guard_name' => 'web'],
            ['name' => 'procurement.invoices.view', 'guard_name' => 'web'],
            ['name' => 'procurement.invoices.create', 'guard_name' => 'web'],
            ['name' => 'procurement.invoices.update', 'guard_name' => 'web'],
            ['name' => 'procurement.invoices.post', 'guard_name' => 'web'],
            ['name' => 'procurement.invoices.mismatch.approve', 'guard_name' => 'web'],
            ['name' => 'procurement.invoices.mismatch.reject', 'guard_name' => 'web'],

            // Account Payable Payments
            ['name' => 'procurement.payments.view', 'guard_name' => 'web'],
            ['name' => 'procurement.payments.create', 'guard_name' => 'web'],
            ['name' => 'procurement.payments.manage', 'guard_name' => 'web'],

            // Alerts
            ['name' => 'alerts.view', 'guard_name' => 'web'],
            ['name' => 'alerts.manage', 'guard_name' => 'web'],
        ];

        // Create permissions
        $createdPermissions = [];
        foreach ($permissions as $permission) {
            $createdPermissions[$permission['name']] = Permission::create($permission);
        }

        // Define roles with their permissions
        $rolePermissions = [
            'super_admin' => array_keys($createdPermissions), // All permissions

            'admin' => [
                'dashboard.view',
                'portfolio.view',
                'projects.view',
                'projects.create',
                'projects.update',
                'projects.delete',
                'reports.view',
                'reports.export',
                'project_progress.update',
                'project_cost.update',
                'project_reports.manage',
                'approvals.view',
                'approvals.approve',
                'approvals.reject',
                'procurement.requisitions.view',
                'procurement.requisitions.create',
                'procurement.requisitions.submit',
                'procurement.requisitions.approve',
                'procurement.requisitions.reject',
                'procurement.orders.view',
                'procurement.orders.create',
                'procurement.orders.issue',
                'procurement.orders.cancel',
                'procurement.receipts.view',
                'procurement.receipts.create',
                'procurement.receipts.receive',
                'procurement.receipts.cancel',
                'procurement.invoices.view',
                'procurement.invoices.create',
                'procurement.invoices.update',
                'procurement.invoices.post',
                'procurement.invoices.mismatch.approve',
                'procurement.invoices.mismatch.reject',
                'procurement.payments.view',
                'procurement.payments.create',
                'procurement.payments.manage',
                'alerts.view',
                'alerts.manage',
                'settings.manage',
            ],

            'project_manager' => [
                'dashboard.view',
                'projects.view',
                'projects.create',
                'projects.update',
                'reports.view',
                'reports.export',
                'project_progress.update',
                'project_cost.update',
                'project_reports.manage',
                'approvals.view',
                'procurement.requisitions.view',
                'procurement.requisitions.create',
                'procurement.requisitions.submit',
                'procurement.orders.view',
                'procurement.orders.create',
                'procurement.orders.issue',
                'procurement.receipts.view',
                'procurement.receipts.create',
                'procurement.receipts.receive',
                'procurement.invoices.view',
                'procurement.invoices.create',
                'procurement.invoices.update',
                'procurement.invoices.post',
                'procurement.invoices.mismatch.approve',
                'procurement.invoices.mismatch.reject',
                'procurement.payments.view',
                'procurement.payments.create',
                'procurement.payments.manage',
                'alerts.view',
            ],

            'project_member' => [
                'dashboard.view',
                'projects.view',
                'reports.view',
                'reports.export',
                'project_reports.manage',
                'approvals.view',
                'procurement.requisitions.view',
                'procurement.invoices.view',
                'alerts.view',
            ],

            'viewer' => [
                'dashboard.view',
                'portfolio.view',
                'projects.view',
                'reports.view',
                'approvals.view',
                'alerts.view',
            ],
        ];

        // Create roles and assign permissions
        foreach ($rolePermissions as $roleName => $permissions) {
            $role = Role::create([
                'name' => $roleName,
                'guard_name' => 'web',
            ]);

            $permissionModels = [];
            foreach ($permissions as $permissionName) {
                if (isset($createdPermissions[$permissionName])) {
                    $permissionModels[] = $createdPermissions[$permissionName];
                }
            }

            $role->syncPermissions($permissionModels);
        }

        $this->command->info('Roles and Permissions seeded successfully!');
        $this->command->info('Roles: '.implode(', ', array_keys($rolePermissions)));
        $this->command->info('Total Permissions: '.count($permissions));
    }
}
