<?php

namespace Database\Seeders;

use App\Domain\Approval\Models\ApprovalFlow;
use Illuminate\Database\Seeder;

class ApprovalFlowSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        ApprovalFlow::query()->updateOrCreate(
            ['module' => 'daily_report'],
            [
                'flow_name' => 'Default Daily Report Approval Flow',
                'levels' => [
                    ['level' => 1, 'role' => 'mandor'],
                    ['level' => 2, 'role' => 'site_manager'],
                    ['level' => 3, 'role' => 'project_manager'],
                    ['level' => 4, 'role' => 'manager'],
                ],
            ],
        );

        ApprovalFlow::query()->updateOrCreate(
            ['module' => 'purchase_requisition'],
            [
                'flow_name' => 'Default Purchase Requisition Approval Flow',
                'levels' => [
                    ['level' => 1, 'role' => 'project_manager'],
                    ['level' => 2, 'role' => 'admin'],
                ],
            ],
        );
    }
}
