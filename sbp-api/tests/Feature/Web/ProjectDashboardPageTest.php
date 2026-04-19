<?php

namespace Tests\Feature\Web;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class ProjectDashboardPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_portfolio_dashboard_page_renders(): void
    {
        $this->actingAsUserWithPermissions(['dashboard.view']);
        $this->createProject('Portfolio Project Seed');

        $response = $this->get('/admin/dashboard');

        $response->assertOk();
    }

    public function test_portfolio_dashboard_page_contains_expected_sections_and_project_link(): void
    {
        $this->actingAsUserWithPermissions(['dashboard.view']);
        $projectId = $this->createProject('Portfolio Dashboard Project Alpha');

        $response = $this->get('/admin/dashboard');

        $response->assertOk()
            ->assertSee('Portfolio Dashboard', false)
            ->assertSee('Executive Summary', false)
            ->assertSee('KPI Cards', false)
            ->assertSee('Total Projects', false)
            ->assertSee('Active Projects', false)
            ->assertSee('Completed Projects', false)
            ->assertSee('Total Budget', false)
            ->assertSee('Total Cost', false)
            ->assertSee('Average Progress', false)
            ->assertSee('Average SPI', false)
            ->assertSee('Average CPI', false)
            ->assertSee('Most Critical Project', false)
            ->assertSee('Portfolio Health', false)
            ->assertSee('Portfolio Trend', false)
            ->assertSee('Top Risk Projects', false)
            ->assertSee('Health Summary', false)
            ->assertSee('Not Started', false)
            ->assertSee('Excellent', false)
            ->assertSee('Warning', false)
            ->assertSee('Danger', false)
            ->assertSee('Projects', false)
            ->assertSee('All', false)
            ->assertSee('In Progress', false)
            ->assertSee('Risk', false)
            ->assertSee('Top Risk Projects', false)
            ->assertSee('Priority Actions', false)
            ->assertSee('Risk Score', false)
            ->assertSee('Risk Level', false)
            ->assertSee('Action Plan', false)
            ->assertSee('Generate Plan', false)
            ->assertSee('Week 1', false)
            ->assertSee('Week 2', false)
            ->assertSee('Week 3', false)
            ->assertSee('Insight:', false)
            ->assertSee('Average Progress', false)
            ->assertSee('Export Portfolio PDF', false)
            ->assertSee(route('admin.dashboard.pdf'), false)
            ->assertSee('https://cdn.jsdelivr.net/npm/chart.js', false)
            ->assertSee('project-status-chart', false)
            ->assertSee('resource-utilization-chart', false)
            ->assertSee('Financial Summary', false)
            ->assertSee('KPI Widgets', false)
            ->assertSee('Projects On Track', false)
            ->assertSee('Overdue Daily Reports', false)
            ->assertSee('Budget Variance', false)
            ->assertSee('Portfolio Dashboard Project Alpha', false)
            ->assertSee(route('admin.projects.dashboard', ['project' => $projectId]), false);
    }

    public function test_portfolio_dashboard_pdf_export_returns_downloadable_pdf(): void
    {
        $this->actingAsUserWithPermissions(['reports.export']);
        $this->createProject('Portfolio Dashboard PDF Project');

        $response = $this->post('/admin/dashboard/pdf');

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
        $response->assertHeader('content-disposition');
    }

    public function test_portfolio_dashboard_page_can_filter_danger_projects(): void
    {
        $this->actingAsUserWithPermissions(['dashboard.view']);
        $response = $this->get('/admin/dashboard?filter=danger');

        $response->assertOk()
            ->assertSee('Projects', false)
            ->assertSee('/admin/dashboard?filter=danger', false);
    }

    public function test_weekly_portfolio_report_page_renders_with_expected_sections(): void
    {
        $this->actingAsUserWithPermissions(['reports.view']);
        $this->createProject('Weekly Portfolio Report Project');

        $response = $this->get('/admin/reports/weekly-portfolio?week=current');

        $response->assertOk()
            ->assertSee('Weekly Portfolio Report', false)
            ->assertSee('Executive Portfolio Summary', false)
            ->assertSee('Portfolio Trend', false)
            ->assertSee('Top Risk Projects', false)
            ->assertSee('Priority Actions', false)
            ->assertSee('Recommendation Highlights', false)
            ->assertSee('Current Week', false)
            ->assertSee('Previous Week', false)
            ->assertSee('Export Weekly PDF', false);
    }

    public function test_weekly_portfolio_report_pdf_export_returns_downloadable_pdf(): void
    {
        $this->actingAsUserWithPermissions(['reports.export']);
        $this->createProject('Weekly Portfolio PDF Project');

        $response = $this->get('/admin/reports/weekly-portfolio/pdf?week=previous');

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
        $response->assertHeader('content-disposition');
    }

    public function test_project_dashboard_page_renders(): void
    {
        $this->actingAsUserWithPermissions(['projects.view']);
        $projectId = $this->createProject();

        $response = $this->get("/admin/projects/{$projectId}/dashboard");

        $response->assertOk();
    }

    public function test_project_dashboard_page_contains_expected_sections_and_api_urls(): void
    {
        $this->actingAsUserWithPermissions(['projects.view']);
        $projectId = $this->createProject('Dashboard Project Alpha');

        $response = $this->get("/admin/projects/{$projectId}/dashboard");

        $response->assertOk()
            ->assertSee('Dashboard Project Alpha', false)
            ->assertSee('KPI Summary', false)
            ->assertSee('Project Health', false)
            ->assertSee('Project Status', false)
            ->assertSee('Progress Chart', false)
            ->assertSee('Cost Chart', false)
            ->assertSee('Alerts', false)
            ->assertSee('Cost Breakdown', false)
            ->assertSee('Risk Trend', false)
            ->assertSee('Current Risk Score', false)
            ->assertSee('Change', false)
            ->assertSee('Insight', false)
            ->assertSee('RAP Item Drilldown', false)
            ->assertSee('Forecast', false)
            ->assertSee('Savings %', false)
            ->assertSee('Schedule Performance Index', false)
            ->assertSee('Cost Performance Index', false)
            ->assertSee('https://cdn.jsdelivr.net/npm/chart.js', false)
            ->assertSee('project-progress-chart', false)
            ->assertSee('project-cost-chart', false)
            ->assertSee('project-risk-trend-chart', false)
            ->assertSee('Export PDF Report', false)
            ->assertSee('export-dashboard-pdf', false)
            ->assertSee('export-dashboard-pdf-form', false)
            ->assertSee('name="progress_chart_image"', false)
            ->assertSee('name="cost_chart_image"', false)
            ->assertSee('method="POST"', false);
    }

    public function test_project_dashboard_pdf_export_returns_downloadable_pdf(): void
    {
        $this->actingAsUserWithPermissions(['projects.view']);
        $projectId = $this->createProject('Dashboard PDF Export Project');

        $response = $this->get("/admin/projects/{$projectId}/dashboard/pdf");

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
        $response->assertHeader('content-disposition');
    }

    public function test_project_dashboard_pdf_export_accepts_posted_chart_image_and_logo_inputs(): void
    {
        $this->actingAsUserWithPermissions(['projects.view']);
        $projectId = $this->createProject('Dashboard PDF Export With Charts');

        $tinyPng = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8Xw8AAoMBgR1fJcYAAAAASUVORK5CYII=';

        $response = $this->post("/admin/projects/{$projectId}/dashboard/pdf", [
            'logo_image' => $tinyPng,
            'progress_chart_image' => $tinyPng,
            'cost_chart_image' => $tinyPng,
        ]);

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
    }

    private function createProject(string $name = 'Project Dashboard Web'): string
    {
        $user = User::query()->create([
            'name' => 'Dashboard Web Tester',
            'email' => sprintf('dashboard-web-%s@example.com', Str::uuid()->toString()),
            'password' => 'secret123',
        ]);

        $projectId = (string) Str::uuid();

        DB::table('projects')->insert([
            'id' => $projectId,
            'name' => $name,
            'created_by' => $user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $projectId;
    }

    /**
     * @param  array<int, string>  $permissions
     */
    private function actingAsUserWithPermissions(array $permissions): User
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $user = User::query()->create([
            'name' => 'Web Permission Tester',
            'email' => sprintf('web-permissions-%s@example.com', Str::uuid()->toString()),
            'password' => 'secret123',
        ]);

        $user->givePermissionTo($permissions);

        $this->actingAs($user);

        return $user;
    }
}
