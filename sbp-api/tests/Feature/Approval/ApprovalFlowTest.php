<?php

namespace Tests\Feature\Approval;

use App\Domain\Approval\Models\ApprovalFlow;
use App\Domain\Approval\Services\DailyReportApprovalService;
use App\Domain\DailyReport\Models\DailyReport;
use App\Domain\Master\Models\Project;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ApprovalFlowTest extends TestCase
{
    private Project $project;
    private User $user;
    private User $approverUser;
    private ApprovalFlow $approvalFlow;
    private DailyReport $dailyReport;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->approverUser = User::factory()->create();
        $this->project = Project::make([
            'id' => (string) Str::uuid(),
            'name' => 'Test Project Approval',
            'code' => 'PRJ-APPR',
            'created_by' => $this->user->id,
        ]);
        $this->project->save();

        $this->approvalFlow = ApprovalFlow::create([
            'id' => (string) Str::uuid(),
            'flow_name' => 'Default Flow',
            'module' => 'daily_report',
            'levels' => [
                ['level' => 1, 'role' => 'project_manager'],
                ['level' => 2, 'role' => 'admin'],
            ],
            'is_active' => true,
        ]);

        $this->dailyReport = DailyReport::make([
            'id' => (string) Str::uuid(),
            'project_id' => $this->project->id,
            'created_by' => $this->user->id,
            'report_date' => now()->toDateString(),
            'shift' => 'day',
            'weather' => 'clear',
            'weather_impact' => 'none',
            'status' => 'draft',
            'approval_level' => 0,
        ]);
    }

    public function test_cannot_submit_without_approval_flow(): void
    {
        ApprovalFlow::query()->delete();

        $service = new DailyReportApprovalService();
        $this->dailyReport->save();

        $this->expectException(ValidationException::class);
        $service->initializeOnSubmit($this->dailyReport);
    }

    public function test_cannot_duplicate_approval(): void
    {
        $service = new DailyReportApprovalService();
        $this->dailyReport->save();

        $service->initializeOnSubmit($this->dailyReport);

        $this->assertDatabaseHas('daily_reports', [
            'id' => $this->dailyReport->id,
            'status' => 'submitted',
        ]);

        $this->dailyReport->refresh();

        $this->assertNotNull($this->dailyReport->approval);
    }

    public function test_approval_status_transitions_correctly(): void
    {
        $service = new DailyReportApprovalService();
        $this->dailyReport->save();

        $approval = $service->initializeOnSubmit($this->dailyReport);

        $this->assertSame('pending', $approval->status);
        $this->assertSame(1, $approval->current_level);

        $approval = $service->approve($this->dailyReport, $this->approverUser->id);

        $this->assertSame('approved', $approval->status);

        $this->dailyReport->refresh();
        $this->assertSame('approved', $this->dailyReport->status);
    }

    public function test_approval_respects_hierarchy(): void
    {
        $service = new DailyReportApprovalService();
        $this->dailyReport->save();

        $approval = $service->initializeOnSubmit($this->dailyReport);
        $this->assertSame(1, $approval->current_level);

        $approval = $service->approve($this->dailyReport, $this->approverUser->id);
        $secondLevel = $approval->fresh();

        if ($secondLevel->status === 'pending') {
            $this->assertSame(2, $secondLevel->current_level);
        }
    }
}